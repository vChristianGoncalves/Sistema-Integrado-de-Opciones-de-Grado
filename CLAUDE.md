# Instrucciones para Claude en este proyecto

Responde en español.

Lee la bitácora del proyecto antes de empezar; tiene el contexto, las decisiones tomadas y el estado actual:

@BITACORA.md

## Mantener la bitácora al día
Cada vez que en la conversación se tome una decisión, se instale algo, se cambie la configuración
o se modifique el proyecto, actualiza `BITACORA.md` en la misma sesión:
- Añade una entrada con la fecha (AAAA-MM-DD) en "Registro de cambios".
- Actualiza la sección afectada (stack, entorno, alojamiento, pendientes…) para que refleje el estado actual.
- Marca o añade tareas en "Pendientes".

## Secretos
- El repositorio es público en GitHub. Nunca escribas contraseñas, tokens ni claves en `BITACORA.md`,
  `CLAUDE.md` ni en ningún archivo que no esté ignorado por git.
- Las credenciales locales van en `credenciales.local` (ignorado por la regla `*.local` del `.gitignore`).
