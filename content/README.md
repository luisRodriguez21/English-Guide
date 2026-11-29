# Contenido de English Guide

Todo el contenido (temario, secciones, quizzes) vive aquí en archivos JSON. Las pantallas son plantillas que leen estos
archivos: para agregar o corregir contenido **no hay que tocar código**.

## Agregar o corregir una sección (paso a paso)

1. Crea la plantilla: `php artisan content:new 2 5a` (libro 2, sección 5A). Genera
   `secciones/libro-2/5a.json` y `quizzes/2-5a.json` con los temas del temario ya puestos.
2. Llena los textos (explicación en español, ejemplos en inglés, quiz…). El formato está abajo.
3. Revisa que todo esté bien: `php artisan content:check --online`
   (valida la estructura, que cada respuesta del quiz exista y que enlaces y videos funcionen).
4. Abre la sección en el navegador (`/libro/2/5a`) y revisa cómo se ve.

## Agregar un libro nuevo

1. Agrega el libro en `temario.json` (mismo formato: `id` = `libro-4`, lecciones con secciones A/B y el checkpoint).
2. Agrega su nivel, resumen y color en `libros.json`: `"4": { "level": "Avanzado", "summary": "…", "color": "#8E4BD6" }`.
3. Crea sus secciones con `content:new` como arriba. El libro aparece solo en Inicio, Buscar, Practicar y Repaso.

## Checkpoint

`quizzes/checkpoint-N.json` es un quiz mixto que toma preguntas de otros quizzes (`mixed_from`). Aparece en la página
`/libro/N/checkpoint` en cuanto existe.

# Formato del contenido

Todo es JSON plano, pensado para poder importarlo después a otra app (Study Wiki). Nada de HTML dentro del contenido:
el formato dentro de una frase usa este marcado ligero:

| Marcado | Resultado |
|---|---|
| `**texto**` | negrita |
| `*texto*` | cursiva |
| `==texto==` | resaltador amarillo (palabra clave del ejemplo) |
| `~~texto~~` | tachado (forma incorrecta) |
| `[[S:texto]]` | función gramatical subrayada con su color (`S`, `DO`, `IO`, `OP`, `PN`) |

## Archivos

- `temario.json`: temario de los 3 libros (fase 1, sin cambios). Libro → lecciones → secciones A/B, checkpoint tras la 7.
  Si una sección trae `reorganizado`, sus campos reemplazan a los originales.
- `libros.json`: nivel y resumen de cada libro.
- `sinonimos.json`: palabra en español → término en inglés para el buscador.
- `secciones/libro-N/<id>.json`: contenido propio de una sección.
- `quizzes/<id>.json`: un quiz por tema (`3-8a`), mixto (`mix-3`) o de checkpoint (`checkpoint-3`).

## Sección

```json
{
  "book": 3, "section": "8A", "title": "Creatividad y relative clauses",
  "blocks": [
    { "type": "phrasal_verbs", "title": "Phrasal verbs o idioms (forms es opcional)", "items": [
      { "verb": "figure out", "es": "resolver", "meaning": "find the answer",
        "forms": { "base": "", "third": "", "past": "", "participle": "", "ing": "" }, "example": "Bill ==figured out== ..." } ] },
    { "type": "grammar", "title": "...", "explain": "...", "formula": ["..."],
      "functions": [{ "code": "S", "name": "Sujeto", "hint": "...", "example": "[[S:What he said]] was true." }],
      "examples": [{ "from": "forma larga (opcional)", "en": "...", "es": "..." }],
      "table": { "columns": ["..."], "rows": [["..."]] },
      "tip": "...", "common_error": { "wrong": "...", "right": "..." } },
    { "type": "vocabulary", "title": "...", "intro": "opcional", "words": [{ "en": "apple", "es": "manzana", "img": "🍎" }] },
    { "type": "videos", "items": [{ "youtube": "ID", "title": "...", "channel": "...", "duration": "4:10" }] },
    { "type": "video", "title": "Video propio", "src": "/videos/noun-clauses.mp4", "poster": "opcional" },
    { "type": "quiz", "quiz": "3-8a" },
    { "type": "speaking", "title": "...", "dialog": [{ "who": "A", "en": "...", "es": "..." }], "items": ["I'm really ==annoyed== because ==…==."] },
    { "type": "links", "items": [{ "title": "...", "url": "https://www.englisch-hilfen.de/en/..." }] }
  ]
}
```

Notas:
- Cada palabra del vocabulario abre el diccionario Cambridge. Para otra palabra usa `"dict": "otra-palabra"`; para
  ninguna, `"dict": false` (o `"dictionary": false` en todo el bloque, p. ej. para números o frases largas).
- Los videos de YouTube se incrustan sin cookies; `content:check --online` avisa si un video no permite incrustarse.
- Todos los campos de `grammar` salvo `title` son opcionales. El orden de los bloques es el orden en pantalla
(objetivos → expresiones → gramática → vocabulario → video → quiz → speaking).

## Quiz

```json
{
  "id": "3-9a", "title": "...", "book": 3, "section": "9A",
  "questions": [
    { "type": "choice",   "prompt": "Do you know where ___?", "options": ["...", "..."], "answer": 1, "why": "..." },
    { "type": "function", "prompt": "¿Qué función tiene? ==What he said== was true.", "options": ["S", "DO", "OP", "PN"], "answer": 0, "why": "..." },
    { "type": "order",    "prompt": "Ordena la pregunta.", "words": ["Can", "you", "..."], "answer": "Can you ...", "why": "..." },
    { "type": "input",    "prompt": "Completa: She ___ (be) late.", "answer": "was", "accept": ["was not"], "why": "..." }
  ]
}
```

Quiz mixto: en lugar de `questions` y `section`, usa `"label"` y
`"mixed_from": [{ "quiz": "3-8a", "questions": [0, 2, 4] }]`.
