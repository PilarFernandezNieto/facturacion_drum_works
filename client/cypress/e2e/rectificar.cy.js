describe('Rectificar una factura', () => {
  const anio = new Date().getFullYear();

  beforeEach(() => {
    cy.reiniciarBD();
    cy.login();
    cy.crearBoloEmitido();
  });

  it('rectifica una factura cobrada y devuelve la diferencia', () => {
    cy.contains('[data-cy="fila-factura"]', `001B/${anio}`)
      .contains('button', 'PDTE.')
      .click();
    cy.contains('Factura marcada como pagada').should('be.visible');

    cy.contains('[data-cy="fila-factura"]', `001B/${anio}`)
      .contains('button', 'Rectif.')
      .click();

    cy.contains('label', 'Motivo').parent().find('select').select('importe');
    cy.contains('label', 'Cómo se presenta')
      .parent()
      .find('select')
      .should('have.value', 'sustitucion');
    cy.contains('label', 'Base imponible correcta')
      .parent()
      .find('input')
      .clear()
      .type('400');

    cy.contains('380,00').should('be.visible');
    cy.contains('-95,00').should('be.visible');

    cy.contains('button', 'Crear borrador de rectificativa').click();
    cy.contains('Borrador de rectificativa creado').should('be.visible');
    cy.contains('[data-cy="fila-factura"]', `001B/${anio}`).should(
      'contain',
      'Rectificativa en borrador',
    );

    cy.visit('/facturas/rectificativas');

    cy.contains('[data-cy="fila-factura"]', 'Sala de Pruebas')
      .contains('button', 'Emitir PDF')
      .click();
    cy.contains('button', 'Sí, continuar').click();

    cy.contains('[data-cy="fila-factura"]', `001R/${anio}`, { timeout: 15000 })
      .should('contain', `Rectifica 001B/${anio}`)
      .and('contain', '-95.00€');

    cy.contains('[data-cy="fila-factura"]', `001R/${anio}`)
      .contains('button', 'DEVOLVER')
      .click();
    cy.contains('Factura marcada como pagada').should('be.visible');

    cy.contains('[data-cy="fila-factura"]', `001R/${anio}`).contains(
      'button',
      'DEVUELTA',
    );

    cy.visit('/facturas/bolos');
    cy.contains('[data-cy="fila-factura"]', `001B/${anio}`)
      .should('contain', `Rectificada por 001R/${anio}`)
      .and('not.contain', 'Rectif.');

    cy.visit('/historial');
    cy.get('tbody tr').should('have.length', 1);
    cy.get('tbody tr td').eq(5).should('contain', '475,00');
    cy.get('tbody tr td').eq(6).should('contain', '-95,00');
    cy.get('tbody tr td').eq(7).should('contain', '380,00');
    cy.get('tbody tr td').eq(8).should('contain', '380,00');
  });
});
