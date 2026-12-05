# Development

Install `rimba/work-pack` in a Rimba host with Composer and run `php artisan migrate`.
The Asas-based provider loads the package migrations directly; no publishing is required.
Rimba's Team panel discovers the package resources after its package cache is refreshed.
For package development, install its development dependencies and run `vendor/bin/pest`;
the dependency installation is local and is not part of the add-on.
Install permissions for the appropriate guard with `php artisan work-pack:install-permissions --guard=web`.
The authenticated user model must support Laravel's `can()` and Spatie permissions when enforcement is enabled.

Published instructions are immutable. Create a revision from the instruction view to make changes.
The execution form records the signed result and the version that was executed; blocking prerequisites
and measurement limits are validated on the server.
