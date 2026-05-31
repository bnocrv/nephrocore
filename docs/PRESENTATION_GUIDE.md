# Guia de apresentação comercial

## Preparação

```bash
php artisan migrate
php artisan nephrocore:demo-prepare
php artisan nephrocore:system-check
npm run build
```

No ambiente exclusivo da reunião, configure:

```dotenv
NEPHROCORE_DEMO_MODE=true
NEPHROCORE_ENVIRONMENT_LABEL=DEMONSTRAÇÃO
```

## Perfis disponíveis

Todos usam a senha `DemoNephroCore123!`.

| Perfil | Usuário |
| --- | --- |
| Administrador | `admin.demo@nephrocore.local` |
| Médico | `medico.demo@nephrocore.local` |
| Enfermagem | `enfermagem.demo@nephrocore.local` |
| Faturamento | `faturamento.demo@nephrocore.local` |
| Auditoria | `auditoria.demo@nephrocore.local` |

## Roteiro sugerido

1. Dashboard executivo e contexto multiunidade.
2. Paciente, prontuário, timeline e alertas clínicos.
3. Sala HD, agenda semanal e operação real-time.
4. SAE, prescrição de enfermagem e checklist.
5. Estoque, consumo por sessão e rastreabilidade de lote.
6. SUS, TISS, glosas e indicadores financeiros.
7. Analytics e Compliance.

## Posicionamento

TDMS, ICP-Brasil e homologações externas devem ser apresentados como integrações preparadas para evolução, não como integrações produtivas concluídas.
