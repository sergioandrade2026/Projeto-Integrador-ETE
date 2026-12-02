<?php
function password_options(): array { return ['memory_cost'=>19456,'time_cost'=>2,'threads'=>1]; }
function hash_password(string $password): string { return password_hash($password,PASSWORD_ARGON2ID,password_options()); }
