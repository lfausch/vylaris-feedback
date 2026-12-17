# Widgets

Voraussetzungen: Das Projekt ist öffentlich, verlangt keine Anmeldung zum Ansehen, und die Domain der einbettenden Seite
steht in den Projekteinstellungen unter «Erlaubte Domains für Einbettungen» (z. B. `www.example.com`).
Die fertigen Codezeilen stehen im Projekt unter «Widgets».

```html
<script src="https://feedback.example.com/widget.js" data-project="produkt" data-label="Feedback" async></script>
```

| Attribut | Werte | Bedeutung |
|---|---|---|
| `data-project` | Kürzel | Pflicht |
| `data-widget` | `button` (Standard), `feedback`, `roadmap`, `changelog` | Art |
| `data-position` | `bottom-right`, `bottom-left` | Position des Buttons |
| `data-color` | `#rrggbb` | Farbe |
| `data-label` | Text | Beschriftung |
| `data-lang` | `de`, `en`, `fr`, `it` | Sprache |
| `data-theme` | `auto`, `light`, `dark` | Darstellung |
| `data-projects` | Kürzel, durch Komma getrennt | Projektauswahl |
| `data-target`, `data-height` | CSS-Selektor, Pixel | Ziel und Höhe eingebetteter Widgets |

Hat die einbettende Seite eine eigene Content-Security-Policy, muss die Feedback-Domain in `script-src` und `frame-src` stehen.

Die Widgets verwenden keine Cookies. Wer abstimmt oder schreibt, erhält einen sechsstelligen Code per E-Mail; die Anmeldung
gilt nur für dieses Projekt und wird im `sessionStorage` des Widgets gehalten.
