describe('Facturas de clases', () => {
  beforeEach(() => {
    cy.reiniciarBD();
    cy.login();
  });

  it('genera factura solo a los alumnos activos', () => {
    cy.visit('/facturas/clases');

    cy.contains('button', 'Generar Clases (Mes)').click();

    cy.contains('button', 'Sí, continuar').click();

    cy.contains('Se han generado 1 borradores nuevos').should('be.visible');

    cy.contains('[data-cy="fila-factura"]', 'Alumna Activa')
      .should('contain', 'BORRADOR')
      .and('contain', '60.00€');

    cy.contains('[data-cy="fila-factura"]', 'Alumno Inactivo').should(
      'not.exist',
    );
  });

  it('generar dos veces no duplica facturas', () => {
    cy.visit('/facturas/clases');

    cy.contains('button', 'Generar Clases (Mes)').click();

    cy.contains('button', 'Sí, continuar').click();

    cy.contains('Se han generado 1 borradores nuevos').should('be.visible');
    cy.contains('Se han generado 1 borradores nuevos').should('not.exist');

    cy.contains('button', 'Generar Clases (Mes)').click();

    cy.contains('button', 'Sí, continuar').click();
    cy.contains('Todos los alumnos ya tienen factura para este mes').should(
      'be.visible',
    );

    cy.get('[data-cy="fila-factura"]').should('have.length', 1);
  });
});
