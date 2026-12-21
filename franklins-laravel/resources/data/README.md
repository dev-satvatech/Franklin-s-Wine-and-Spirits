# Data files

## common-passwords.txt

The 10,000 most common passwords, one per line, used by `App\Rules\NotCommonPassword` to refuse easy-to-guess
passwords at sign-up and password reset. The check runs locally: passwords are never sent to any outside service.

Source: SecLists, `Passwords/Common-Credentials/10k-most-common.txt`
(https://github.com/danielmiessler/SecLists), MIT License, Copyright (c) 2018 Daniel Miessler.
Downloaded 2026-12-21. To use a longer list, replace the file (same format) and run the tests.
