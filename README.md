# Polymarket MCP Server

Este proyecto expone datos del mercado de predicciones de Polymarket como herramientas para LLMs.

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
