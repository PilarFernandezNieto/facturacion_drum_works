describe('Login', () => {
  beforesEach(() => {
    cy.reiniciarBD();
  });
  it('muestra el formulario', () => {
    cy.visit('/login');
    cy.contains('button', 'Iniciar Sesión').should('be.visible');
  });

  it('entra al panel con un usuario correcto', () => {
    cy.visit('/login');
    cy.get('input[type="email"]').type('e2e@example.com');
    cy.get('input[type="password"]').type('password');
    cy.contains('button', 'Iniciar Sesión').click();
    cy.location('pathname').should('eq', '/');
  });
});
