# MCP Token Optimizer

Servidor MCP en Laravel con datos de mercados de predicción de Polymarket y un chat que compara dos formas de dar herramientas a un LLM:

- **`vector`**: busca por embeddings las herramientas relevantes para cada pregunta y solo envía esas.
- **`all`**: envía el catálogo completo en cada turno.

El panel `/metrics` muestra, para cada modo, los tokens, la latencia y el coste estimado.

El catálogo tiene 8 herramientas reales y 26 simuladas (`app/Mcp/Tools/Fake/`). Las simuladas devuelven respuestas fijas y solo sirven para que la comparación tenga un catálogo de tamaño realista.

## Requisitos

- PHP 8.4 y Composer
- Node.js y npm
- Una clave de [xAI](https://x.ai/api) para el chat y otra de [OpenAI](https://platform.openai.com/) para los embeddings

El servidor MCP funciona sin claves: las APIs que consulta son públicas.

## Instalación

```bash
git clone https://github.com/DemboNauta/mcp-token-optimizer.git
cd mcp-token-optimizer
composer run setup
```

Añade `XAI_API_KEY` y `OPENAI_API_KEY` al fichero `.env` y genera los embeddings de las herramientas:

```bash
php artisan mcp:tools:index
```

Sin este paso, el modo `vector` solo ofrece las herramientas definidas en `MCP_TOOL_RETRIEVAL_CORE`.

## Uso

```bash
php artisan serve --port=8001
```

| URL | Contenido |
|---|---|
| `http://localhost:8001` | Chat con selector de modo |
| `http://localhost:8001/metrics` | Comparativa de métricas |
| `http://localhost:8001/mcp` | Endpoint MCP (Streamable HTTP) |

## Herramientas reales

| Herramienta | Función |
|---|---|
| `search-markets-tool` | Busca mercados binarios (sí/no) |
| `search-events-tool` | Busca eventos con varios resultados posibles |
| `get-market-price-tool` | Precio actual de un mercado |
| `get-orderbook-tool` | Libro de órdenes |
| `find-edges-tool` | Detecta posibles arbitrajes |
| `get-momentum-tool` | Detecta volumen inusual y señales direccionales |
| `get-live-price-tool` | Precio de criptomonedas, acciones y materias primas |
| `convert-currency-tool` | Conversión de divisas |

## Seguridad

Este proyecto es una demo para uso local. Ninguna ruta tiene autenticación ni límite de peticiones. Si lo expones a internet, cualquiera podría gastar el saldo de tus claves desde `/api/chat`, leer en `/metrics` los mensajes enviados y borrar las métricas. Añade autenticación y pon `APP_DEBUG=false` antes de desplegarlo.

## Tests

```bash
composer run test
```

## Tratamiento de Embeddings (Búsqueda Vectorial)

En este sistema, **no** utilizamos una base de datos vectorial nativa o externa (como Pinecone, Qdrant o extensiones como `sqlite-vss`). Dado que el volumen de "Tools" (herramientas MCP) es manejable, hemos optado por una solución más ágil, rápida y sin dependencias pesadas basada en **SQLite** y **PHP**.

### ¿Cómo funciona el RAG / Retriever?

1. **Almacenamiento (SQLite):** 
   Los embeddings de cada herramienta se guardan como un array numérico en una columna JSON de la tabla `mcp_tool_embeddings`. Todo reside en la base de datos local `database/database.sqlite`, gestionada por el modelo `App\Models\McpToolEmbedding`.

2. **Recuperación total en Memoria:** 
   Cuando se hace una pregunta al Agente (modo RAG), la aplicación hace un select para obtener **todos** los embeddings guardados en la tabla (`McpToolEmbedding::query()->get()`).

3. **Generación del Vector de la Consulta:** 
   La aplicación utiliza la API (por defecto OpenAI) para transformar la pregunta del usuario en su respectivo **vector** (matriz de dimensiones).

4. **Cálculo de Similitud en PHP:** 
   En lugar de delegar la búsqueda vectorial a la base de datos, el servicio `app/Services/ToolRetriever.php` ejecuta una función de **Similitud del Coseno** (`cosine`) escrita de forma nativa en PHP. Compara el vector de la pregunta contra cada uno de los vectores de las tools recuperadas en el paso 2.

5. **Ranking y Selección:** 
   Los resultados se ordenan del más alto al más bajo y se seleccionan únicamente las herramientas en el Top `K` (por ejemplo las 4 mejores) configurado en la aplicación, inyectándolas en el prompt final del LLM.

Este enfoque permite mantener la infraestructura extremadamente sencilla de desplegar (solo requiere PHP y SQLite) ofreciendo resultados inmediatos (en el orden de los milisegundos) para la cantidad de herramientas con las que trabaja este servidor.

## Licencia

[MIT](LICENSE). Las skills de terceros incluidas en `.claude/skills/` conservan su propia licencia.

Proyecto sin relación con Polymarket. Los datos que ofrece no son asesoramiento financiero.
