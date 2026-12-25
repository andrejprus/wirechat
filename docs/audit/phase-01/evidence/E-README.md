# Agent E evidence

| File | Content |
|---|---|
| `E-probes.php.txt` | Pest probes (recording broadcaster). Copy to `tests/Feature/EProbeTest.php` in a throwaway clone. |
| `E-reverb-probe.php.txt` | Publish to a real Reverb server with default limits (port used: 18857). |
| `E-other-events-probe.php.txt` | Payload bytes of the other five events. |
| `E-inventory.output.txt` | Output of `E-inventory.sh`. |
| `E-probe-results.jsonl` | Outputs of the probes. Timings are noisy (load average 30-50). |
| `E-inventory.sh` | Source inventories used in documents 16 and 20-23, 35. |

"risky" in the Pest output means a probe has no assertions; it records values.
