/**
 * El marcador oscuro, como el panel de un estadio. Es la seña visual de la web.
 */
export default function Marcador({ partido, grande = false }) {
    const { golesLocal, golesVisitante, penaltis, desenlace } = partido;
    const clase = `marcador${grande ? ' marcador-grande' : ''}`;

    if (golesLocal === null || golesVisitante === null) {
        return (
            <span className={`${clase} marcador-pendiente`} aria-label="Resultado pendiente">
                Pendiente
            </span>
        );
    }

    return (
        <span className="marcador-bloque">
            <span className={clase} aria-label={`${golesLocal} a ${golesVisitante}`}>
                <span>{golesLocal}</span>
                <i aria-hidden="true" />
                <span>{golesVisitante}</span>
            </span>
            {penaltis ? <small className="marcador-nota">Pen. {penaltis}</small> : desenlace === 'Prórroga' ? <small className="marcador-nota">Prórroga</small> : null}
        </span>
    );
}
