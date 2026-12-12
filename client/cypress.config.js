import { defineConfig } from 'cypress';
import { execFileSync } from 'node:child_process';
import path from 'node:path';

export default defineConfig({
  e2e: {
    baseUrl: 'http://localhost:5173',
    setupNodeEvents(on, config) {
      const carpetaApi = path.resolve(config.projectRoot, '../api');

      const artisan = (args) =>
        execFileSync('php', ['artisan', ...args, '--env=e2e'], {
          cwd: carpetaApi,
          encoding: 'utf8',
        });

      on('task', {
        reiniciarBD() {
          const salida = artisan([
            'config:show',
            'database.connections.mysql.database',
          ]);
          if (!salida.includes('drummerworks_test')) {
            throw new Error(
              'La base de datos no es la de tests. No se borra nada.',
            );
          }
          artisan(['migrate:fresh', '--seeder=E2eSeeder']);
          return null;
        },
      });
    },
  },
});
