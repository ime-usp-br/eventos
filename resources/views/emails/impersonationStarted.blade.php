<html>
    <body>
        <p>Olá {{ explode(' ', $log->impersonated->name ?? '')[0] }},</p>
        <p></p>
        <p>
            Informamos que um operador autorizado acessou o Sistema de Eventos em seu nome
            (impersonação auditada).
        </p>
        <p></p>
        <ul>
            <li><b>Operador (Número USP):</b> {{ $log->impersonator_codpes ?? 'não informado' }}</li>
            <li><b>Justificativa:</b> {{ $log->justification }}</li>
            <li><b>Escopo autorizado:</b> {{ $log->scopeDescription() }}</li>
            <li><b>Encerramento previsto:</b> {{ $log->expires_at?->format('d/m/Y H:i') }}</li>
        </ul>
        <p>
            Se você não reconhece esse acesso, procure o suporte do sistema e informe o
            identificador do registro de auditoria {{ $log->id }}.
        </p>
        <p>
            Essa mensagem foi gerada automaticamente pelo <a href="{{ url('') }}">Sistema de Eventos</a>
        </p>
    </body>
</html>
