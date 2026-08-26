# CLAUDE.md

## Response format

At the end of every task, write your final summary as plain markdown to `.cc-report.md`
in the repo root, then run:

```
pbcopy < .cc-report.md
```

Overwrite `.cc-report.md` each time. Keep it self-contained — assume it will be pasted
into a separate chat with no terminal context.
