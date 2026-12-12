function crearBorrador() {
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

  cy.contains('475.00 €').should('be.visible');

  cy.contains('button', 'Crear Borrador Serie B').click();
}

describe('Facturas de bolos', () => {
  beforeEach(() => {
    cy.reiniciarBD();
    cy.login();
  });

  it('crea un borrador con su IVA e IRPF', () => {
    cy.visit('/facturas/bolos');
    crearBorrador();
    cy.contains('Borrador B generado con éxito').should('be.visible');
    cy.contains('[data-cy="fila-factura"]', 'Sala de Pruebas')
      .should('contain', 'BORRADOR')
      .and('contain', '475.00€');
  });

  it('emite el borrador y lo marca como pagado', () => {
    const anio = new Date().getFullYear();

    crearBorrador();

    cy.contains('[data-cy="fila-factura"]', 'Sala de Pruebas')
      .contains('button', 'Emitir PDF')
      .click();
    cy.contains('button', 'Sí, continuar').click();

    cy.contains('[data-cy="fila-factura"]', `001B/${anio}`, {
      timeout: 15000,
    }).should('be.visible');

    cy.readFile(`cypress/downloads/FRA 001B-${anio}.pdf`).should('exist');

    cy.contains('[data-cy="fila-factura"]', `001B/${anio}`)
      .contains('button', 'PDTE')
      .click();

    cy.contains('Factura marcada como pagada').should('be.visible');

    cy.reload();

    cy.contains('[data-cy="fila-factura"]', `001B/${anio}`).should(
      'contain',
      'PAGADA',
    );
  });

  it('generación mensual', () => {});
});
