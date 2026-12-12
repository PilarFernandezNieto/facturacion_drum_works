Cypress.Commands.add('reiniciarBD', () => {
  cy.task('reiniciarBD');
});

Cypress.Commands.add('login', () => {
  cy.visit('/login');
  cy.get('input[type="email"]').type('e2e@example.com');
  cy.get('input[type="password"]').type('password');
  cy.contains('button', 'Iniciar Sesión').click();
  cy.location('pathname').should('eq', '/');
});

Cypress.Commands.add('crearBorradorBolo', (aplicarIrpf = true) => {
  cy.visit('/facturas/bolos');

  cy.contains('button', 'Nueva Factura Bolo').click();

  cy.contains('label', 'Cliente (Entidad/').parent().find('select').select(1);
  cy.contains('label', 'Concepto')
    .parent()
    .find('textarea')
    .type('Concierto de prueba');
  cy.contains('label', 'Fecha').parent().find('input').type('2026-11-20');
  cy.contains('label', 'Base Imponible')
    .parent()
    .find('input')
    .clear()
    .type('500');

  if (aplicarIrpf) {
    cy.contains('475.00 €').should('be.visible');
  } else {
    cy.contains('label', 'IRPF').find('input[type="checkbox"]').uncheck();
    cy.contains('550.00 €').should('be.visible');
  }

  cy.contains('button', 'Crear Borrador Serie B').click();
});

Cypress.Commands.add('crearBoloEmitido', () => {
  const anio = new Date().getFullYear();

  cy.crearBorradorBolo();
  cy.contains('[data-cy="fila-factura"]', 'Sala de Pruebas')
    .contains('button', 'Emitir PDF')
    .click();
  cy.contains('button', 'Sí, continuar').click();

  cy.contains('[data-cy="fila-factura"]', `001B/${anio}`, {
    timeout: 15000,
  }).should('be.visible');
});
