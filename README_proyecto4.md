# Proyecto 4 — Analogías Vectoriales (Aritmética Word2Vec)

## 1. Introducción

Este proyecto implementa la operación más icónica de la semántica vectorial: la **aritmética de embeddings**. La idea, popularizada por **word2vec** en 2013, es que los vectores semánticos no solo miden similitud, sino que permiten hacer operaciones matemáticas con significado:

> *«rey» − «hombre» + «mujer» = «reina»*

Esto es posible porque los embeddings aprenden relaciones implícitas durante el entrenamiento. La diferencia entre los vectores de «rey» y «hombre» captura el concepto de *realeza*, y al sumárselo a «mujer» obtenemos un vector que apunta hacia «reina» en el espacio semántico.

El proyecto permite al usuario introducir tres palabras (A, B, C) y una lista de candidatos, y el sistema determina cuál de ellos completa mejor la analogía *«A es a B como C es a …»*.

---

## 2. Desarrollo técnico

### Tecnologías utilizadas

| Capa | Tecnología | Función |
|------|-----------|---------|
| Frontend | HTML5 + CSS3 + JavaScript (ES2022) | Interfaz de analogías con inputs dinámicos |
| Backend | PHP 8+ con extensión cURL | Obtención de embeddings y aritmética vectorial |
| Motor IA | Ollama (`/api/embeddings`) | Generación de vectores semánticos |
| Modelo | `nomic-embed-text` | Modelo de embeddings de 768 dimensiones |
| Matemáticas | Aritmética vectorial + similitud coseno | Operación A−B+C y ranking de candidatos |

### Arquitectura del flujo

```
Usuario (navegador)
    │
    │  fetch() POST JSON { word_a, word_b, word_c, candidatos[] }
    ▼
proxy_rag4.php  (PHP)
    │
    │  HTTP POST  /api/embeddings  ×(3 + N candidatos) peticiones
    ▼
Ollama  (ia.ricardorm.es/api/embeddings)
    │
    │  JSON  { "embedding": [v1, v2, ..., v768] }  para cada palabra
    ▼
proxy_rag4.php
    │   target = embA − embB + embC   (aritmética elemento a elemento)
    │   score_i = cosineSimilarity(target, emb_candidato_i)
    │   sort descendente por score
    ▼
JavaScript  →  ranking de candidatos con barras animadas
```

### Funcionamiento paso a paso

1. El usuario introduce las palabras A, B y C (ej: «rey», «hombre», «mujer») y entre 2 y 6 candidatos (ej: «reina», «princesa», «emperatriz», «dama»).
2. JavaScript envía el payload a `proxy_rag4.php`.
3. PHP llama a Ollama `3 + N` veces (una por cada palabra A, B, C y una por cada candidato) para obtener sus vectores de embedding.
4. Se calcula el **vector objetivo** restando y sumando los vectores:

```php
// target = emb_A − emb_B + emb_C  (elemento a elemento, 768 dimensiones)
for ($i = 0; $i < $len; $i++) {
    $target[] = $embA[$i] - $embB[$i] + $embC[$i];
}
```

5. Para cada candidato se calcula la **similitud coseno** entre su embedding y el vector objetivo:

```php
function cosineSimilarity(array $a, array $b): float {
    $dot = $normA = $normB = 0.0;
    for ($i = 0; $i < count($a); $i++) {
        $dot   += $a[$i] * $b[$i];
        $normA += $a[$i] * $a[$i];
        $normB += $b[$i] * $b[$i];
    }
    return $dot / (sqrt($normA) * sqrt($normB));
}
```

6. Los candidatos se ordenan de mayor a menor puntuación. El primero es la respuesta de la analogía.
7. JavaScript renderiza el ganador en grande y el ranking completo con barras animadas en cascada (cada barra aparece con un delay de `i × 120ms`).

### ¿Por qué funciona la aritmética vectorial?

Los modelos de embeddings aprenden que ciertas direcciones del espacio vectorial corresponden a relaciones semánticas consistentes. La dirección «rey → hombre» (que es el vector `emb_rey − emb_hombre`) codifica el concepto de *masculinidad real*. Si partimos de «mujer» y le sumamos esa dirección, llegamos al punto del espacio donde vive «reina».

Esta propiedad se llama **paralelismo de relaciones** y fue la gran revelación del paper de word2vec (*Mikolov et al., 2013*).

### Errores comunes y cómo evitarlos

- **Candidatos con significado muy similar entre sí**: Si todos los candidatos son sinónimos (ej: «reina», «soberana», «monarca»), las puntuaciones serán muy parecidas y el resultado poco discriminativo. Es mejor mezclar candidatos de diferentes categorías semánticas.
- **Palabras ambiguas**: «banco» puede ser institución financiera o asiento. El embedding promedia los sentidos. Los resultados serán más precisos con palabras de significado único.
- **Demasiados candidatos**: El límite está en 6 para evitar sobrecargar Ollama con muchas peticiones encadenadas. Con el modelo `nomic-embed-text` cada embedding tarda ~200ms.

---

## 3. Aplicación práctica

El sistema incluye tres ejemplos predefinidos accesibles con un solo clic:

```javascript
const analogias = [
  { a:'rey',    b:'hombre', c:'mujer',   candidatos:['reina','princesa','emperatriz','dama']  },
  { a:'Madrid', b:'España', c:'Francia', candidatos:['París','Lyon','Berlín','Bruselas']      },
  { a:'perro',  b:'tierra', c:'agua',    candidatos:['pez','delfín','ballena','tiburón']      },
];
```

Al seleccionar el ejemplo «rey − hombre + mujer», el sistema envía 7 peticiones a Ollama (3 términos + 4 candidatos), calcula el vector objetivo `emb(rey) − emb(hombre) + emb(mujer)`, y ordena los candidatos por similitud coseno con ese vector. El resultado esperado es que «reina» ocupe la primera posición con la puntuación más alta.

Este mismo tipo de aritmética es la base del **reasoning by analogy** que utilizan los LLM modernos y los sistemas de búsqueda semántica en producción.

---

## 4. Conclusión

Este proyecto demuestra de forma visual e interactiva una de las propiedades matemáticas más elegantes de los embeddings: que el **significado puede sumarse y restarse como vectores**. La operación `A − B + C` conecta directamente con el Proyecto 3 (RAG), donde la búsqueda semántica usa la misma similitud coseno para encontrar documentos relevantes, y con el Proyecto 1, donde el LLM que genera las respuestas fue entrenado usando exactamente esta geometría semántica como fundamento de su comprensión del lenguaje.
