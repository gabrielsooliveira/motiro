<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Convite para Squad — Motirõ</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8f9fa; padding: 24px; color: #212529;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px; border: 1px solid #e9ecef;">
        <h2 style="margin-top: 0; color: #0d6efd;">Convite para o Squad {{ $squad->name }}</h2>
        <p>Olá!</p>
        <p>
            <strong>{{ $inviter?->name ?? 'O líder' }}</strong> convidou você para fazer parte do Squad
            <strong>{{ $squad->name }}</strong> na plataforma <strong>Motirõ</strong>.
        </p>
        @if($squad->description)
            <p style="color: #6c757d; background: #f8f9fa; padding: 12px; border-radius: 8px;">
                {{ $squad->description }}
            </p>
        @endif
        <p style="margin: 24px 0;">
            <a href="{{ $inviteUrl }}" style="display: inline-block; background: #0d6efd; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: bold;">
                Ver convite do Squad
            </a>
        </p>
        <p style="font-size: 12px; color: #6c757d;">
            Se o botão não funcionar, copie e cole este link no navegador: {{ $inviteUrl }}
        </p>
    </div>
</body>
</html>
