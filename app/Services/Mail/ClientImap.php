<?php

namespace App\Services\Mail;

use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\Connection\Protocols\ImapProtocol;
use Webklex\PHPIMAP\Exceptions\AuthFailedException;
use Webklex\PHPIMAP\Exceptions\ImapServerErrorException;

/**
 * Client IMAP qui s'identifie comme les webmails (Roundcube…) : AUTHENTICATE PLAIN (RFC 4616) quand le
 * serveur le propose. Identifiant et mot de passe partent encodés en base64, en UTF-8 : aucun caractère
 * (@ _ - " \ espace, accents, symboles) n'est altéré par les règles de guillemets de la commande LOGIN.
 * Sinon, LOGIN avec le mot de passe en « littéral » IMAP (transmis octet pour octet) s'il n'est pas en ASCII simple.
 */
class ClientImap extends Client
{
    protected function authenticate(): void
    {
        $c = $this->connection;
        if (!$c instanceof ImapProtocol || $this->authentication === 'oauth') {
            parent::authenticate();
            return;
        }

        $caps = array_map('strtoupper', (array) ($c->getCapabilities()->validatedData() ?: []));
        if (in_array('AUTH=PLAIN', $caps, true)) {
            $this->authentifierPlain($c, in_array('SASL-IR', $caps, true));
            return;
        }
        if (!preg_match('/^[\x20-\x7E]*$/', $this->username.$this->password)) {
            $this->connexionLitterale($c);
            return;
        }
        parent::authenticate();
    }

    private function authentifierPlain(ImapProtocol $c, bool $saslIr): void
    {
        $jeton = base64_encode("\0".$this->username."\0".$this->password);
        try {
            if ($saslIr) {
                $c->requestAndResponse('AUTHENTICATE', ['PLAIN', $jeton], true);
            } else {
                $reponse = $c->sendRequest('AUTHENTICATE', ['PLAIN'], $tag);
                $ligne = $c->nextLine($reponse);
                if (!str_starts_with($ligne, '+')) throw new ImapServerErrorException(trim($ligne));
                $c->write($reponse, $jeton);
                $c->readResponse($reponse, $tag, true);
            }
        } catch (\Throwable $e) {
            throw new AuthFailedException('failed to authenticate', 0, $e);
        }
    }

    /** LOGIN avec des littéraux : {n} puis les octets exacts, sans guillemets ni échappement. */
    private function connexionLitterale(ImapProtocol $c): void
    {
        try {
            $c->requestAndResponse('LOGIN', [
                ['{'.strlen($this->username).'}', $this->username],
                ['{'.strlen($this->password).'}', $this->password],
            ], true);
        } catch (\Throwable $e) {
            throw new AuthFailedException('failed to authenticate', 0, $e);
        }
    }
}
