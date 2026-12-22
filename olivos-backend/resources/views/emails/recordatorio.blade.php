<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Recordatorio de tratamientos</title>
</head>
{{-- Tablas y estilos en línea: es lo que respetan los clientes de correo --}}
<body style="margin:0; padding:0; background-color:#eef0f3; font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif; color:#111827;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef0f3;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background-color:#ffffff; border-radius:16px; overflow:hidden;">
                <tr>
                    <td style="background-color:#4a6835; padding:28px;">
                        <p style="margin:0 0 6px; font-size:12px; letter-spacing:1px; text-transform:uppercase; color:#d9e8cf;">Registro de Olivos</p>
                        <h1 style="margin:0; font-size:22px; line-height:1.3; color:#ffffff;">
                            {{ $avisos->count() === 1 ? 'Tienes un tratamiento pendiente' : "Tienes {$avisos->count()} tratamientos pendientes" }}
                        </h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 28px 8px;">
                        <p style="margin:0 0 18px; font-size:15px; line-height:1.5;">Hola, {{ $usuario->name }}. Esto es lo que toca aplicar:</p>

                        @foreach ($avisos as $aviso)
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:14px; border:1px solid #e5e7eb; border-radius:12px;">
                                <tr>
                                    <td style="padding:16px 18px;">
                                        <span style="display:inline-block; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:bold; {{ $aviso['urgente'] ? 'background-color:#fef3c7; color:#92400e;' : 'background-color:#f0f7eb; color:#355228;' }}">
                                            {{ $aviso['cuando'] }} · {{ $aviso['fecha'] }}
                                        </span>
                                        <p style="margin:12px 0 2px; font-size:18px; font-weight:bold;">{{ $aviso['tipo'] }}</p>
                                        <p style="margin:0; font-size:14px; color:#6b7280;">{{ $aviso['parcela'] }}</p>
                                        @if ($aviso['productos'])
                                            <p style="margin:10px 0 0; font-size:14px;"><span style="color:#6b7280;">Productos:</span> {{ $aviso['productos'] }}</p>
                                        @endif
                                        @if ($aviso['responsable'])
                                            <p style="margin:6px 0 0; font-size:14px;"><span style="color:#6b7280;">Responsable:</span> {{ $aviso['responsable'] }}</p>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:8px 28px 28px;">
                        <a href="{{ $urlTratamientos }}" style="display:inline-block; background-color:#4a6835; color:#ffffff; text-decoration:none; font-size:15px; font-weight:bold; padding:13px 28px; border-radius:10px;">Ver tratamientos</a>
                    </td>
                </tr>
                <tr>
                    <td style="padding:18px 28px; border-top:1px solid #e5e7eb; font-size:12px; line-height:1.5; color:#9ca3af; text-align:center;">
                        Recibes este correo porque tienes activados los avisos por correo.
                        <a href="{{ $urlPerfil }}" style="color:#6b7280;">Cambiar mis avisos</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
