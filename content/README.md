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
- `quizzes/<id>.json`: un quiz por tema (`3-8a`) o mixto (`mix-3`).

## Sección

```json
{
  "book": 3, "section": "8A", "title": "Creatividad y relative clauses",
  "blocks": [
    { "type": "phrasal_verbs", "title": "...", "items": [
      { "verb": "figure out", "es": "resolver", "meaning": "find the answer",
        "forms": { "base": "", "third": "", "past": "", "participle": "", "ing": "" }, "example": "Bill ==figured out== ..." } ] },
    { "type": "grammar", "title": "...", "explain": "...", "formula": ["..."],
      "functions": [{ "code": "S", "name": "Sujeto", "hint": "...", "example": "[[S:What he said]] was true." }],
      "examples": [{ "from": "forma larga (opcional)", "en": "...", "es": "..." }],
      "table": { "columns": ["..."], "rows": [["..."]] },
      "tip": "...", "common_error": { "wrong": "...", "right": "..." } },
    { "type": "vocabulary", "title": "...", "words": [{ "en": "...", "es": "..." }] },
    { "type": "video", "title": "...", "src": "/videos/noun-clauses.mp4", "poster": "opcional" },
    { "type": "quiz", "quiz": "3-8a" },
    { "type": "speaking", "title": "...", "items": ["I'm really ==annoyed== because ==…==."] }
  ]
}
```

Todos los campos de `grammar` salvo `title` son opcionales. El orden de los bloques es el orden en pantalla
(objetivos → expresiones → gramática → vocabulario → video → quiz → speaking).

## Quiz

```json
{
  "id": "3-9a", "title": "...", "book": 3, "section": "9A",
  "questions": [
    { "type": "choice",   "prompt": "Do you know where ___?", "options": ["...", "..."], "answer": 1, "why": "..." },
    { "type": "function", "prompt": "¿Qué función tiene? ==What he said== was true.", "options": ["S", "DO", "OP", "PN"], "answer": 0, "why": "..." },
    { "type": "order",    "prompt": "Ordena la pregunta.", "words": ["Can", "you", "..."], "answer": "Can you ...", "why": "..." }
  ]
}
```

Quiz mixto: en lugar de `questions` y `section`, usa `"label"` y
`"mixed_from": [{ "quiz": "3-8a", "questions": [0, 2, 4] }]`.
