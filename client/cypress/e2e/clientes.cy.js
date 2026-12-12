describe('Clientes de bolos', () => {
  beforeEach(() => {
    cy.reiniciarBD();
    cy.login();
  });

  it('lista el cliente de pruebas', () => {
    cy.visit('/clientes/bolos');
    cy.contains('Sala de Pruebas').should('be.visible');
  });

  it('crea un cliente de bolos', () => {
    cy.visit('/clientes/bolos');
    cy.contains('button', 'Nuevo').click();

    cy.contains('label', 'Nombre Completo')
      .parent()
      .find('input')
      .type('Bar La Esquina');
    cy.contains('label', 'NIF / CIF').parent().find('input').type('B12345678');

    cy.contains('button', 'Guardar').click();

    cy.contains('Cliente creado').should('be.visible');
    cy.contains('Bar La Esquina').should('be.visible');
  });

  it('edita el nombre de un cliente', () => {
    cy.visit('/clientes/bolos');

    cy.contains('[data-cy="fila-cliente"]', 'Sala de Pruebas')
      .find('button[title="Editar"]')
      .click();

    cy.contains('label', 'Nombre Completo')
      .parent()
      .find('input')
      .clear()
      .type('Sala Renombrada');
    cy.contains('button', 'Guardar').click();

    cy.contains('Cliente actualizado').should('be.visible');
    cy.contains('[data-cy="fila-cliente"]', 'Sala Renombrada').should(
      'be.visible',
    );
  });

  it('borra un cliente al confirmar', () => {
    cy.visit('/clientes/bolos');

    cy.contains('[data-cy="fila-cliente"]', 'Sala de Pruebas')
      .find('button[title="Eliminar"]')
      .click();

    cy.contains('button', 'Sí, continuar').click();

    cy.contains('Cliente eliminado').should('be.visible');
    cy.contains('[data-cy="fila-cliente"]', 'Sala de Pruebas').should(
      'not.exist',
    );
  });

  it('no borra un cliente al cancelar', () => {
    cy.visit('/clientes/bolos');

    cy.contains('[data-cy="fila-cliente"]', 'Sala de Pruebas')
      .find('button[title="Eliminar"]')
      .click();

    cy.contains('button', 'Cancelar').click();

    cy.contains('¿Eliminar cliente?').should('not.exist');
    cy.contains('[data-cy="fila-cliente"]', 'Sala de Pruebas').should(
      'be.visible',
    );
  });
});
