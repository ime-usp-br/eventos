# Aviso de privacidade e base legal da inscrição pública — Eventos IME

> **Versão:** 2026.2
> **Etapa:** `ETP-022` — Aviso de privacidade, base legal e consentimento versionado na inscrição
> **Normativa:** `INV-004`, `RGN-012`, `CTN-012`
> **Decisão de origem:** `DOS-011` (Opção B — manter os campos com aviso de privacidade e base legal documentada, com minimização)
> **Fonte legível por máquina:** `lang/pt_BR/privacy.php` (`version`, `registration.*`)
> **Persistência:** `registrations.consent_version` e `registrations.consent_at`
> **Natureza:** aviso técnico e operacional. Não substitui parecer do DPO/Jurídico; as bases legais indicadas são propostas sujeitas à validação final.

---

## 1. Controlador e canal do titular

- **Controlador:** Instituto de Matemática e Estatística da USP (IME-USP).
- **Encarregado (DPO):** `PRIVACY_DPO_CONTACT` (padrão `dpo@ime.usp.br`).
- **Canal para exercer direitos:** `PRIVACY_DSAR_CONTACT` (padrão `privacidade@ime.usp.br`).

## 2. Para que os dados são coletados (finalidade)

Os dados informados na ficha de inscrição são utilizados para:

1. registrar a participação do titular no evento;
2. emitir comprovação de inscrição e, quando aplicável, certificado;
3. enviar comunicações transacionais estritamente relacionadas à inscrição e ao evento.

Nenhum dado é utilizado para finalidade incompatível com as acima. A coleta é limitada aos campos operacionalmente necessários à inscrição e à identificação do participante no evento.

## 3. Campos coletados e necessidade

| Campo | Necessidade operacional |
|---|---|
| `fullName` | Identificação do participante e emissão de comprovação. |
| `nickname` | Identificação no crachá e na lista de presença. |
| `email` | Comunicação transacional da inscrição. |
| `passport` / `rg` | Identificação de participantes estrangeiros e brasileiros, conforme o caso. |
| `phone` | Contato operacional sobre o evento. |
| `affiliation`, `position` | Contextualização institucional do participante. |
| `cep` | Único dado de endereço coletado, para logística e identificação regional do participante. |

Os campos residenciais completos (`address`, `city`, `state`, `country`) e `department` deixaram de ser coletados na ficha pública por decisão de minimização. As colunas permanecem no banco, anuláveis, apenas para preservar a leitura dos registros históricos; novas inscrições não os preenchem.

## 4. Base legal

- **Execução de contrato ou de procedimentos preliminares a pedido do titular** (LGPD, art. 7º, V) para o registro da inscrição e as comunicações transacionais dela decorrentes.
- **Consentimento específico** (LGPD, art. 7º, I) apenas para finalidades opcionais que dele dependam, quando houver, com possibilidade de revogação a qualquer momento.
- **Obrigação legal ou regulatória** (LGPD, art. 7º, II), quando aplicável à comprovação de participação.

O consentimento **não** é usado como base universal: a inscrição em si e as comunicações transacionais apoiam-se na execução de contrato/procedimentos preliminares. A confirmação exigida no formulário é uma **declaração de ciência** do aviso sob essa base contratual, e não um consentimento compulsório; a versão do aviso declarada é registrada para fins de comprovação.

## 5. Retenção e descarte

Os dados de inscrição seguem a política de retenção por entidade definida em `docs/governance/retencao-e-dsar.md` e em `config/privacy.php` (entidade `registrations`). Ao fim do prazo, o registro é expurgado conforme `ETP-020`/`ETP-021`, abrangendo cópias em filas e backups conforme a política.

## 6. Direitos do titular

O titular pode solicitar, pelo canal indicado, acesso, correção, portabilidade, anonimização, eliminação de dados desnecessários ou excessivos e revogação de consentimento, observados os prazos legais e a guarda obrigatória. Os pedidos são atendidos com trilha e SLA conforme `docs/governance/retencao-e-dsar.md`.

## 7. Versionamento e evidência de ciência

- A versão vigente do aviso é `2026.2`, declarada em `lang/pt_BR/privacy.php` (`version`).
- O formulário exibe o aviso, a finalidade e a base legal contratual e exige a declaração de ciência antes da submissão.
- Na submissão, `RegistrationController@store` persiste `consent_version` (versão do aviso declarada) e `consent_at` (data e hora da declaração) em `registrations`. Os nomes das colunas são históricos; seu conteúdo representa a ciência versionada do aviso.
- O servidor rejeita submissões sem a declaração de ciência e versões de aviso desatualizadas, exigindo recarregamento do formulário.
- Qualquer alteração relevante no texto deve incrementar a versão, preservando o histórico das versões anteriormente declaradas.
