<?php

namespace App\Modules\Administration\Enums;

enum SettingGroup: string
{
    case Branding = 'branding';
    case System = 'system';
    case Mail = 'mail';
    case Security = 'security';
    case Integrations = 'integrations';
    case Operations = 'operations';
    case Compliance = 'compliance';
    case Appearance = 'appearance';

    public function label(): string
    {
        return match ($this) {
            self::Branding => 'Identidade visual',
            self::System => 'Sistema',
            self::Mail => 'E-mail e SMTP',
            self::Security => 'Segurança',
            self::Integrations => 'Integrações',
            self::Operations => 'Operação',
            self::Compliance => 'Compliance',
            self::Appearance => 'Aparência',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Branding => 'Nome, logotipos e assinatura institucional do NephroCore.',
            self::System => 'Parâmetros globais de ambiente, suporte e localização.',
            self::Mail => 'Configurações técnicas para envio de e-mails transacionais.',
            self::Security => 'Políticas de sessão, senha e operações sensíveis.',
            self::Integrations => 'Chaves e flags preparadas para integrações externas.',
            self::Operations => 'Parâmetros operacionais do painel e alertas.',
            self::Compliance => 'Retenção, LGPD e regras de exportação auditável.',
            self::Appearance => 'Preferências de tema e apresentação visual.',
        };
    }
}
