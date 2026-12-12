describe('Facturas de bolos', () => {
  beforeEach(() => {
    cy.reiniciarBD();
    cy.login();
  });

  it('crea un borrador con su IVA e IRPF', () => {
    cy.visit('/facturas/bolos');
    cy.crearBorradorBolo();
    cy.contains('Borrador B generado con éxito').should('be.visible');
    cy.contains('[data-cy="fila-factura"]', 'Sala de Pruebas')
      .should('contain', 'BORRADOR')
      .and('contain', '475.00€');
  });

  it('emite el borrador y lo marca como pagado', () => {
    const anio = new Date().getFullYear();

    cy.crearBorradorBolo();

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

  it('crea un borrador sin IRPF', () => {
    cy.crearBorradorBolo(false);
    cy.contains('Borrador B generado con éxito').should('be.visible');

    cy.contains('[data-cy="fila-factura"]', 'Sala de Pruebas')
      .should('contain', '550.00€')
      .find('button[title="Editar borrador"]')
      .click();
    cy.contains('label', 'IRPF')
      .find('input[type="checkbox"]')
      .should('not.be.checked');
    cy.contains('550.00 €').should('be.visible');
  });
});
