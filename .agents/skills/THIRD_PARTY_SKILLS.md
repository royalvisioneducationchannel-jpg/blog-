# Third-party skills

These skills were copied from public GitHub repositories on 2026-12-08. Each one sits in `.agents/skills/<name>` and is linked from `.claude/skills/<name>`, the same layout as the Higgsfield skills.

| Skill | Source repository | Commit | License |
|---|---|---|---|
| impeccable | [pbakaus/impeccable](https://github.com/pbakaus/impeccable) (`plugin/skills/impeccable`) | 9196bd7 | Apache-2.0 |
| design-taste-frontend | [Leonxlnx/taste-skill](https://github.com/Leonxlnx/taste-skill) (`skills/taste-skill`) | 952435f | MIT |
| hallmark | [Nutlope/hallmark](https://github.com/Nutlope/hallmark) (`skills/hallmark`) | 04977e1 | MIT |
| awwwards, jury | [juliobsz/skills](https://github.com/juliobsz/skills) | 86a4076 | MIT |
| clone-site, dom-clone, remix-site, shader-extract | [cth9191/site-clone](https://github.com/cth9191/site-clone) (`skills/*`) | f01d396 | MIT |
| animate | [cth9191/animate](https://github.com/cth9191/animate) (`plugins/animate/skills/animate`) | 7e5eb56 | MIT |
| blender-to-web, blender-by-parts | [cth9191/blender-to-web](https://github.com/cth9191/blender-to-web) (`skills/*`) | 23c7eeb | MIT |
| oil-motion | [oil-oil/oil-motion](https://github.com/oil-oil/oil-motion) | e89f234 | MIT |
| blueprint | [Nyxera0x/blueprint](https://github.com/Nyxera0x/blueprint) | 2d3463e | MIT |

## What was left out

- **Impeccable's plugin hooks.** The plugin's `SessionStart`, `PostToolUse` and `Stop` hooks run its script automatically. Only the skill folder was copied.
- **README-only demo media:** `blueprint/docs/*.gif`, `oil-motion/assets/readme/` and `oil-motion/assets/demo/`. These are used only by the READMEs, not by the skills.
- **Repositories that are not skills:** [DavidHDev/react-bits](https://github.com/DavidHDev/react-bits) (component library, MIT + Commons Clause), [VoltAgent/awesome-design-md](https://github.com/VoltAgent/awesome-design-md) (DESIGN.md collection) and [apekshik/anymachine](https://github.com/apekshik/anymachine) (Blender pipeline). They are too large to vendor here; clone them when needed.

## Notes

- **Not in `skills-lock.json`.** That file is written by the skills CLI, and its hashes could not be reproduced by hand. To track these skills there, re-add them with the CLI.
- **Optional services.** Some skills call outside services only when you supply a key: Hallmark uses `TOGETHER_API_KEY`, and oil-motion uses its own provider keys.
- **Blender.** The Blender skills (blender-to-web, blender-by-parts, blueprint) need Blender installed.
- **Before updating.** Review the upstream changes first: these skills are instructions the agent follows.
