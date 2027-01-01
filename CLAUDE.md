# Invoicius

## TypeScript typy generované z PHP

`resources/js/types/generated.d.ts` a `resources/js/types/index.ts` sa generujú z `app/DTOs` a `app/Enums`. Nikdy ich neupravuj ručne.

- Po každej zmene DTO alebo enumu spusti `npm run types && npm run typecheck` a oprav chyby, ktoré typecheck nájde.
- Po zmene iba vo Vue alebo TypeScript súboroch stačí `npm run typecheck`.
- Nové dáta pre frontend posielaj cez výstupné DTO v `app/DTOs/Output`: `#[TypeScript]`, otypované vlastnosti a `fromModel()`. Nepoužívaj `JsonResource`, jeho `toArray()` generátor nečíta.
- Vstupné dáta z formulárov patria do `app/DTOs/Forms`. Vstupné a výstupné DTO nespájaj.
- Nullable stĺpec má v DTO typ s `?`. Vzťah čítaj vo `fromModel()` len po `relationLoaded()`, inak pošli `null`.
- Vo Vue a TypeScript kóde importuj typy z `@/types` (chat z `@/types/chat`), nepíš ich ručne nanovo.
