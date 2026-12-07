# Security

The checker accepts only `http` and `https`, refuses addresses with embedded passwords, and refuses loopback, link-local, and private addresses. It checks again after DNS and on every redirect. The scheduler secret is compared with `hash_equals` or `password_verify` and is rate limited. Call `YOURLS_SITE/yourls-loader.php?lc=cron&token=…` and repeat while `done` is false. Do not put a live token in a public issue.

## Reporting

Describe a problem privately to the maintainer of the install. Do not open a public issue that includes a working exploit, a live token, or a recovery code.
