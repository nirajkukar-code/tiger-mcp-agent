# Tiger CLI + Tiger MCP: connect an AI agent to Tiger Cloud

Setup notes, MCP config files and a tiny PHP "agent" for the MLH Global Hack Week: Open Source Week
challenge **"Integrate Tiger Cloud with your AI Agent with the Tiger CLI and MCP"**.

Tiger MCP is built into the Tiger CLI. Your AI agent (Claude Code, Cursor, Codex, Gemini CLI,
Copilot CLI, VS Code ...) starts `tiger mcp start` and gets tools to manage Tiger Cloud services
and run SQL, plus docs search and built-in skills.

## Steps - and what needs a Tiger Cloud account

| # | Step | Needs Tiger account? |
| --- | --- | --- |
| 1 | Install the CLI: `curl -fsSL https://cli.tigerdata.com \| sh` (or `brew install --cask timescale/tap/tiger-cli`) | No |
| 2 | `tiger auth login` (add `--headless` on a server/container; opens a browser or prints a code + URL) | **Yes** (sign up / sign in) |
| 3 | `tiger service list` - empty list or your services. Create one with `tiger service create` or via your agent | **Yes** |
| 4 | `tiger mcp install <client>` (e.g. `claude-code`, `cursor`, `codex`, `gemini`, `vscode`, `copilot`) or copy `config/mcp.json` into your client's MCP settings | No (just writes config) |
| 5 | Restart the agent and ask: "Is the Tiger MCP server active?" then "List my Tiger Cloud services" | **Yes** |
| 6 | Optional: `tiger skills install`, read-only mode: `tiger config set read_only all` | Yes for config of services |
| 7 | **Screenshot your Tiger Console dashboard** (and ideally the agent listing/creating a service) and submit it on MLH | **Yes** |

## Files

- `config/mcp.json` - manual MCP server config (the same thing `tiger mcp install` writes).
- `config/mcp-readonly.json` - same, with `TIGER_READ_ONLY=all` so the agent can only read.
- `agent.php` - a ~100 line MCP client that starts `tiger mcp start`, does the MCP handshake,
  lists the 21 tools and calls `service_list` (and optionally `db_query`).
- `PROOF.txt` - real output of `agent.php` against Tiger CLI 0.30.0 on a machine that is **not**
  logged in: handshake and tool list work; `service_list` correctly reports
  "authentication required" until `tiger auth login` is done.

## Run the agent

```bash
php agent.php                                         # handshake + tool list + service_list
php agent.php --service=<service-id> --sql="SELECT now()"   # also runs a read-only query
php agent.php --tiger=/path/to/tiger                  # if tiger is not on your PATH
```

Requires PHP 8+ (CLI) and the Tiger CLI.

## MLH challenge

*Integrate Tiger Cloud with your AI Agent with the Tiger CLI and MCP* - submit a screenshot of
your Tiger Cloud dashboard (after logging in and connecting an agent).

## License

MIT
