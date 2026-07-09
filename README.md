# Datum_ProductAvailability

Módulo que insere, na homepage, uma caixa com um
único **produto em destaque**: título, preço, imagem base e **quantidade disponível para venda**.
Clicar em qualquer parte do elemento leva à página do produto.

A quantidade disponível é a única parte que se atualiza sem recarregar a página — via
**polling AJAX** a cada 15 segundos, refletindo qualquer mudança de estoque (outro cliente
comprando, alteração no admin, importação/integração), não só pedidos feitos na mesma aba.

## Requisitos

- Magento 2.4.6 Open Source (ou compatível) com o tema Luma ativo
- PHP 8.1, 8.2 ou 8.3
- Módulos nativos: `Magento_Catalog`, `Magento_Cms`, `Magento_Config`,
  `Magento_InventorySalesApi` (todos vêm com a instalação padrão)

Nenhum arquivo do tema Luma é alterado — toda a integração visual (CSS) e de layout acontece
dentro da pasta do módulo, usando os mecanismos de extensão nativos do Magento.

## Instalação

1. Copie a pasta do módulo para `app/code/Datum/ProductAvailability` (já é o caminho usado neste
   repositório).
2. Habilite o módulo e atualize o schema/config:

   ```bash
   bin/magento module:enable Datum_ProductAvailability
   bin/magento setup:upgrade
   bin/magento cache:flush
   ```

3. (Opcional, mas recomendado em produção) Compile e implante os assets estáticos:

   ```bash
   bin/magento setup:di:compile
   bin/magento setup:static-content:deploy -f
   ```

## Configuração

Acesse **Admin > Stores > Configuration > Catalog > Product Availability**.

| Campo | Descrição |
|---|---|
| **Enable Featured Product on Homepage** | Habilita/desabilita a exibição da caixa na home. Desabilitado por padrão. |
| **Featured Product SKU** | SKU do produto único a ser exibido. É validado no momento de salvar: rejeita SKU inexistente, de produto desabilitado ou "Not Visible Individually" (ex.: filho de configurável/bundle). |
| **Badge Label** | Texto pequeno exibido acima do título (ex.: "Featured Product"). Pode ficar em branco. |

Os três campos existem em escopo *Website*/*Store View*, então é possível ter um produto em
destaque diferente por loja, se necessário.

Depois de configurar, o card aparece automaticamente como **primeiro elemento** do conteúdo
principal da homepage (abaixo do cabeçalho/menu, ocupando toda a largura), sem precisar editar
nenhuma página CMS.


## Arquitetura e padrões utilizados

- **Reference container**: o card é inserido via `referenceContainer` no layout
  `cms_index_index.xml`, que só afeta a homepage (`cms_index_index`), sem editar CMS nem tema.
- **ViewModel**: `ViewModel\ProductAvailability` concentra a resolução de produto (com store scope
  e validação de habilitado/visível), badge, imagem e estoque inicial. O `Block` fica magro,
  cuidando só de preocupações de layout (price rendering nativo, jsLayout, tags de cache do FPC).
- **jsLayout + Knockout (MVVM)**: o layout declara o componente estaticamente; o bloco
  (`ProductAvailability::getJsLayout()`) mescla o valor inicial e a URL de polling dinamicamente
  antes de serializar.
- **Polling AJAX**: `stock.js` chama `Controller\Ajax\Info` a cada 15 segundos via `setInterval`,
  refletindo qualquer mudança de estoque (outro comprador, admin, importação), não apenas pedidos
  feitos na mesma aba.
- **IdentityInterface**: o `Block` declara as tags de cache do produto (`$product->getIdentities()`)
  para o Full Page Cache invalidar o card quando o produto é salvo.
- **Facade**: `Model\Stock\InfoProvider` esconde a complexidade de resolver stock/website/MSI
  atrás de um único método (`getStockInfo`), usando `GetProductSalableQtyInterface` (API de
  storefront, não a classe do grid do admin).
- **Template Method**: `Model\Config\Backend\ProductSku` estende `Magento\Framework\App\Config\Value`
  e usa `beforeSave()` para validar status **e visibilidade** do SKU antes de persistir.
- **Lazy initialization com sentinela**: `ViewModel::getProduct()` memoiza o produto resolvido,
  distinguindo "ainda não tentei" de "tentei e falhou" para não repetir a consulta.
- **Dependency Injection**: construtores tipados em toda a base, sem uso de `ObjectManager`
  diretamente em nenhum ponto.

## Estrutura de arquivos

```
Datum/ProductAvailability/
├── Block/ProductAvailability.php            # Orquestra layout: price rendering, jsLayout, FPC
├── ViewModel/ProductAvailability.php        # Resolve produto/estoque/imagem/badge (store scope)
├── Controller/Ajax/Info.php                 # Endpoint AJAX consultado pelo polling
├── Model/Config.php                         # Leitura da configuração do admin
├── Model/Config/Backend/ProductSku.php      # Valida o SKU configurado ao salvar (status+visibilidade)
├── Model/Stock/InfoProvider.php             # Calcula a quantidade disponível (salable qty, MSI)
├── etc/acl.xml                              # Permissão do admin
├── etc/adminhtml/system.xml                 # Campos de configuração
├── etc/config.xml                           # Valores padrão
├── etc/frontend/routes.xml                  # Rota do controller AJAX
├── etc/module.xml
└── view/frontend/
    ├── layout/cms_index_index.xml         # Insere o bloco só na homepage
    ├── templates/product/featured.phtml   # Markup do card
    └── web/
        ├── css/source/_module.less        # Estilos (importado automaticamente pelo Luma)
        ├── js/view/stock.js                # View-model Knockout com polling
        └── template/stock.html             # Template Knockout do estoque

