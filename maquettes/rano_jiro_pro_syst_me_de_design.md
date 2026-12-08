---
name: "Rano & Jiro Pro — Système de Design"
description: "Système de design minimaliste clair à 2 tons inspiré d'Apple macOS pour une application de gestion multi-utilisateurs de compteurs, relevés, consommations et paiements en Ariary (Ar) à Madagascar."
---

## Overview

**Rano & Jiro Pro** est conçu pour les entreprises et régies malagasy gérant des compteurs (eau et électricité), des relevés d'index, la facturation de la consommation et les encaissements en Ariary (`Ar`), y compris par Mobile Money. L'esthétique s'inspire directement d'Apple macOS : fenêtres épurées, barre latérale calme, hiérarchie typographique nette, espacements généreux et une discipline stricte à **2 tons** (neutres clairs macOS + bleu-ardoise profond `#002542`) sans aucune couleur superflue.

## Colors

La palette repose exclusivement sur **deux tons** :
- **Ton neutre clair macOS** : fonds blancs et gris très doux (`#FAF9FC`, `#FFFFFF`, `#F4F3F6`, `#EEEDF0`) avec encre anthracite (`#1A1C1E`) et bordures capillaires (`#C3C6CE`).
- **Ton primaire bleu-ardoise profond** : `#002542` pour les actions principales, états actifs et indicateurs clés, accompagné de ses teintes douces (`#E9F1FF`, `#D1E4FF`, `#1B3B5A`) pour les sélections de navigation et badges d'état.

Aucune couleur tertiaire décorative n'est utilisée. Les statuts (payé, en attente, alerte) s'appuient sur la hiérarchie de contraste de ces deux tons, toujours doublée d'une icône et d'un libellé explicite.

```yaml
colors:
  light:
    primary: "#002542"
    on-primary: "#FFFFFF"
    primary-container: "#1B3B5A"
    on-primary-container: "#D1E4FF"
    secondary: "#545F6E"
    on-secondary: "#FFFFFF"
    secondary-container: "#E9F1FF"
    on-secondary-container: "#1A1C1E"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#FAF9FC"
    on-background: "#1A1C1E"
    surface: "#FAF9FC"
    surface-dim: "#DAD9DD"
    surface-bright: "#FFFFFF"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F4F3F6"
    surface-container: "#EEEDF0"
    surface-container-high: "#E9E8EB"
    surface-container-highest: "#E3E2E5"
    on-surface: "#1A1C1E"
    surface-variant: "#DFE2EA"
    on-surface-variant: "#43474D"
    outline: "#73777E"
    outline-variant: "#C3C6CE"
    inverse-surface: "#2F3033"
    inverse-on-surface: "#F1F0F3"
    inverse-primary: "#ABC9EF"
  dark:
    primary: "#ABC9EF"
    on-primary: "#103251"
    primary-container: "#1B3B5A"
    on-primary-container: "#D1E4FF"
    secondary: "#BCC7D8"
    on-secondary: "#27313E"
    secondary-container: "#3F4A58"
    on-secondary-container: "#E9F1FF"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#121316"
    on-background: "#E3E2E5"
    surface: "#121316"
    surface-dim: "#121316"
    surface-bright: "#38393C"
    surface-container-lowest: "#0D0E10"
    surface-container-low: "#1A1C1E"
    surface-container: "#1E2022"
    surface-container-high: "#292A2C"
    surface-container-highest: "#343537"
    on-surface: "#E3E2E5"
    surface-variant: "#43474D"
    on-surface-variant: "#C3C6CE"
    outline: "#8D9198"
    outline-variant: "#43474D"
    inverse-surface: "#E3E2E5"
    inverse-on-surface: "#2F3033"
    inverse-primary: "#436182"
```

## Typography

L'interface associe **Wix Madefor Display** pour les titres nets façon macOS, **Instrument Sans** pour la lecture fluide des formulaires et libellés, et **Spline Sans Mono** pour les numéros de compteurs, index, références de paiement et montants en `Ar` (toujours en `tabular-nums`).

```yaml
typography:
  display-md:
    fontFamily: "Wix Madefor Display"
    fontSize: 34px
    fontWeight: 600
    lineHeight: 42px
    letterSpacing: -0.5px
  display-md-mobile:
    fontFamily: "Wix Madefor Display"
    fontSize: 28px
    fontWeight: 600
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Wix Madefor Display"
    fontSize: 24px
    fontWeight: 600
    lineHeight: 32px
    letterSpacing: -0.3px
  headline-md:
    fontFamily: "Wix Madefor Display"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: -0.15px
  title-md:
    fontFamily: "Instrument Sans"
    fontSize: 15px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-md:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Instrument Sans"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Instrument Sans"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "Instrument Sans"
    fontSize: 11px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.3px
  mono-md:
    fontFamily: "Spline Sans Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0px
```

## Layout & Spacing

L'architecture suit le modèle **Fenêtre macOS unifiée** sur desktop (`1280px` et plus) :
- Une barre latérale fixe (`256px`) sur fond `surface-container-low` dédiée à la navigation des 7 modules métiers et au profil utilisateur actif.
- Une barre d'outils supérieure (`64px`) regroupant le titre de la vue, la recherche rapide, le sélecteur de rôle et le bouton/panneau de **Notifications**.
- Une zone de travail spacieuse avec marges larges (`32px`), espacements généreux (`24px` entre cartes et sections) et formulaires visibles côte à côte ou en panneau latéral structuré.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 32px
```

## Elevation & Depth

Hiérarchie par **couches tonales et bordures capillaires** (`1px solid outline-variant`) dans l'esprit macOS : pas d'ombres lourdes ni de flous agressifs. Les panneaux et fenêtres de formulaire/notification utilisent `surface-container-lowest` (`#FFFFFF`) posé sur `surface` (`#FAF9FC`) avec une bordure fine et une ombre très diffuse uniquement pour les popovers de notification.

## Shapes

Coins arrondis doux et réguliers inspirés de macOS (`8px` pour les champs et boutons, `12px` pour les cartes et panneaux de formulaire, `16px` pour les fenêtres principales).

```yaml
rounded:
  sm: 6px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Transitions sobres, rapides et silencieuses : les survols de lignes et boutons réagissent en `120ms`, les panneaux et notifications apparaissent avec une décélération nette en `220ms`. Aucune animation décorative en boucle.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Langue** : Français professionnel, clair et concis, adapté aux usages d'une entreprise malagasy (ex. opérateurs *MVola*, *Orange Money*, *Airtel Money*, quartiers d'Antananarivo et régions).
- **Devise** : Toujours exprimée en Ariary avec le suffixe `Ar` et séparateur de milliers par espace (ex. `148 500 Ar`).
- **Libellés d'action** : Verbes précis orientés résultat (*Enregistrer le relevé*, *Valider le paiement*, *Ajouter un compteur*, *Créer l'utilisateur*).
- **Notifications** : Messages courts, datés et actionnables (*Paiement MVola reçu · 148 500 Ar · Il y a 4 min*).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Alert** → `@components/alert.html` — `alert-info`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
