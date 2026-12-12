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
