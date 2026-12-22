<?php

class PaymentServiceException extends Exception
{
    private string $mensagemCliente;
    private ?int $retryAfterSeconds;

    public function __construct(
        string $mensagemCliente,
        string $mensagemInterna = '',
        int $code = 500,
        ?Throwable $previous = null,
        ?int $retryAfterSeconds = null
    ) {
        $mensagemInterna = $mensagemInterna !== '' ? $mensagemInterna : $mensagemCliente;

        parent::__construct($mensagemInterna, $code, $previous);

        $this->mensagemCliente = $mensagemCliente !== ''
            ? $mensagemCliente
            : 'Não foi possível concluir a operação no momento. Tente novamente mais tarde.';
        $this->retryAfterSeconds = $retryAfterSeconds !== null && $retryAfterSeconds > 0
            ? $retryAfterSeconds
            : null;
    }

    public function getMensagemCliente(): string
    {
        return $this->mensagemCliente;
    }

    public function getRetryAfterSeconds(): ?int
    {
        return $this->retryAfterSeconds;
    }
}
