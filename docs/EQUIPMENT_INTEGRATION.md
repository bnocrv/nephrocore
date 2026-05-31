# Integração De Equipamentos

O Prompt 35 preparou os indicadores dialíticos para receber dados de equipamentos por meio de `data_source = equipment_integration` e inputs externos em `DialysisIndicatorService`.

No estado atual do repositório não há `EquipmentDataApplicatorService` concreto. Quando o serviço de TDMS/equipamentos for adicionado, ele deve preencher pesos pré/pós quando confiáveis, registrar a origem do dado e disparar `CalculateSessionIndicatorsJob` sem duplicar eventos clínicos.
