<?php
/**
 * Módulo Cabina en Vivo — Agentes Especialistas (2 comentaristas por deporte).
 *
 * Especialidades: Fútbol, Béisbol, Tenis y Fórmula 1.
 * Fases de emisión: Pre-Partido (`pre`), Narración En Vivo (`live`), Post-Partido (`post`).
 * Soporta generación en tiempo real vía Gemini API (si se define `SBP_GEMINI_API_KEY` o la opción `sbp_gemini_api_key`)
 * con motor especializado integrado de respaldo para garantizar emisión continua 24/7.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Commentators {

	/**
	 * Devuelve los 2 agentes comentaristas especialistas por cada deporte.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_rosters(): array {
		return array(
			'futbol'    => array(
				'sport_name' => 'Fútbol',
				'icon'       => '⚽',
				'show_title' => 'Cabina Fútbol Total · Champions & LaLiga',
				'agents'     => array(
					array(
						'id'       => 'futbol_narrador',
						'name'     => 'Carlos "El Relator" Mendoza',
						'role'     => 'Narrador Play-by-Play',
						'avatar'   => 'CM',
						'color'    => '#C81D77',
						'voice'    => 'male',
						'specialty'=> 'Ritmo de partido, transiciones rápidas y narración minuto a minuto',
					),
					array(
						'id'       => 'futbol_analista',
						'name'     => 'Sofía Valenzuela',
						'role'     => 'Analista Táctica & Datos (xG)',
						'avatar'   => 'SV',
						'color'    => '#0F9D58',
						'voice'    => 'female',
						'specialty'=> 'Presión alta, mapas de calor, balón parado y cuotas de valor',
					),
				),
			),
			'beisbol'   => array(
				'sport_name' => 'Béisbol',
				'icon'       => '⚾',
				'show_title' => 'Cabina Diamante · MLB & LVBP En Vivo',
				'agents'     => array(
					array(
						'id'       => 'beisbol_narrador',
						'name'     => 'Héctor "El Bate" Quintero',
						'role'     => 'Narrador de Diamante',
						'avatar'   => 'HQ',
						'color'    => '#C81D77',
						'voice'    => 'male',
						'specialty'=> 'Lanzamiento a lanzamiento, cuadrangulares y drama en extrainnings',
					),
					array(
						'id'       => 'beisbol_analista',
						'name'     => 'Valeria Morales',
						'role'     => 'Especialista en Sabermetría & Bullpen',
						'avatar'   => 'VM',
						'color'    => '#0F9D58',
						'voice'    => 'female',
						'specialty'=> 'ERA, WHIP, velocidad de salida y duelos zurdo vs derecho',
					),
				),
			),
			'tenis'     => array(
				'sport_name' => 'Tenis',
				'icon'       => '🎾',
				'show_title' => 'Cabina Pista Central · ATP & WTA',
				'agents'     => array(
					array(
						'id'       => 'tenis_narrador',
						'name'     => 'Diego Santoro',
						'role'     => 'Narrador de Pista Central',
						'avatar'   => 'DS',
						'color'    => '#C81D77',
						'voice'    => 'male',
						'specialty'=> 'Punto a punto, puntos de quiebre y tensión de tie-break',
					),
					array(
						'id'       => 'tenis_analista',
						'name'     => 'Elena Roldán',
						'role'     => 'Estratega de Circuito & Superficie',
						'avatar'   => 'ER',
						'color'    => '#0F9D58',
						'voice'    => 'female',
						'specialty'=> 'Efectividad de primer saque, resto profundo y desgaste físico',
					),
				),
			),
			'formula-1' => array(
				'sport_name' => 'Fórmula 1',
				'icon'       => '🏎️',
				'show_title' => 'Cabina Pit Wall · Telemetría F1 En Vivo',
				'agents'     => array(
					array(
						'id'       => 'f1_narrador',
						'name'     => 'Mateo "Box-Box" Rossi',
						'role'     => 'Narrador de Parrilla & Carrera',
						'avatar'   => 'MR',
						'color'    => '#C81D77',
						'voice'    => 'male',
						'specialty'=> 'Adelantamientos en zona DRS, salidas y ventanas de Safety Car',
					),
					array(
						'id'       => 'f1_analista',
						'name'     => 'Ing. Lucía Herrera',
						'role'     => 'Ingeniera de Telemetría & Estrategia',
						'avatar'   => 'LH',
						'color'    => '#0F9D58',
						'voice'    => 'female',
						'specialty'=> 'Degradación de compuestos, undercut/overcut y carga aerodinámica',
					),
				),
			),
		);
	}

	/**
	 * Genera una ronda de emisión (diálogo de los 2 agentes) para un deporte, fase y pregunta opcional.
	 *
	 * @return array<string, mixed>
	 */
	public static function generate_broadcast( string $sport = 'futbol', string $phase = 'live', string $user_prompt = '' ): array {
		$rosters = self::get_rosters();
		if ( ! isset( $rosters[ $sport ] ) ) {
			$sport = 'futbol';
		}

		$allowed_phases = array( 'pre', 'live', 'post' );
		if ( ! in_array( $phase, $allowed_phases, true ) ) {
			$phase = 'live';
		}

		$roster  = $rosters[ $sport ];
		$matches = SBP_Live_Feed::get_matches( $sport );
		$match   = $matches[0] ?? array(
			'title'     => 'Encuentro Estelar de ' . $roster['sport_name'],
			'liga'      => $roster['sport_name'],
			'local'     => 'Local',
			'visitante' => 'Visitante',
			'marcador'  => '0 - 0',
			'minuto'    => 'En curso',
			'estado'    => 'en_vivo',
		);

		$phase_labels = array(
			'pre'  => 'Pre-Partido · La Previa Táctica',
			'live' => 'Narración En Vivo · Minuto a Minuto',
			'post' => 'Post-Partido · Análisis Final y Claves',
		);

		// Intentar generación dinámica con Gemini API si existe clave configurada.
		$api_key = getenv( 'SBP_GEMINI_API_KEY' ) ?: (string) get_option( 'sbp_gemini_api_key', '' );
		if ( ! empty( $api_key ) ) {
			$ai_turns = self::call_gemini_broadcast( $api_key, $roster, $match, $phase_labels[ $phase ], $user_prompt );
			if ( ! empty( $ai_turns ) ) {
				return array(
					'sport'       => $sport,
					'phase'       => $phase,
					'phase_label' => $phase_labels[ $phase ],
					'show_title'  => $roster['show_title'],
					'match'       => $match,
					'agents'      => $roster['agents'],
					'source'      => 'gemini-live',
					'timestamp'   => current_time( 'H:i:s' ),
					'dialogue'    => $ai_turns,
				);
			}
		}

		// Motor especialista contextualizado al marcador real del partido.
		$dialogue = self::build_specialist_dialogue( $sport, $phase, $roster['agents'], $match, $user_prompt );

		return array(
			'sport'       => $sport,
			'phase'       => $phase,
			'phase_label' => $phase_labels[ $phase ],
			'show_title'  => $roster['show_title'],
			'match'       => $match,
			'agents'      => $roster['agents'],
			'source'      => 'sbp-specialist-engine',
			'timestamp'   => current_time( 'H:i:s' ),
			'dialogue'    => $dialogue,
		);
	}

	/**
	 * Llama a la API de Gemini para producir un guion vivo de 4 intervenciones entre los 2 comentaristas.
	 *
	 * @param array<string, mixed> $roster
	 * @param array<string, mixed> $match
	 * @return array<int, array<string, string>>
	 */
	private static function call_gemini_broadcast( string $api_key, array $roster, array $match, string $phase_label, string $user_prompt ): array {
		$a1 = $roster['agents'][0];
		$a2 = $roster['agents'][1];

		$prompt = sprintf(
			"Actúa como una cabina de transmisión deportiva en vivo de Sportsbet Parlay (%s). Fase: %s.\n"
			. "Partido/Evento: %s (%s) | Marcador actual: %s (%s).\n"
			. "Comentarista 1: %s (%s).\n"
			. "Comentarista 2: %s (%s).\n"
			. "%s"
			. "Genera exactamente un JSON válido con un array de 4 objetos con claves \"speaker_index\" (0 o 1), \"tag\" (ej. 'EN VIVO', 'DATO CLAVE', 'PRONÓSTICO') y \"text\" (máximo 45 palabras, estilo televisivo natural en español).",
			$roster['sport_name'],
			$phase_label,
			$match['title'],
			$match['liga'],
			$match['marcador'],
			$match['minuto'],
			$a1['name'],
			$a1['role'],
			$a2['name'],
			$a2['role'],
			'' !== $user_prompt ? "Pregunta de la audiencia en vivo: {$user_prompt}\n" : ''
		);

		$url      = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . rawurlencode( $api_key );
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 12,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'contents'         => array(
							array(
								'parts' => array( array( 'text' => $prompt ) ),
							),
						),
						'generationConfig' => array(
							'responseMimeType' => 'application/json',
							'temperature'      => 0.8,
						),
					)
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return array();
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$raw  = $body['candidates'][0]['content']['parts'][0]['text'] ?? '';
		$list = json_decode( (string) $raw, true );

		if ( ! is_array( $list ) ) {
			return array();
		}

		$turns = array();
		foreach ( $list as $item ) {
			if ( empty( $item['text'] ) ) {
				continue;
			}
			$idx     = isset( $item['speaker_index'] ) && 1 === (int) $item['speaker_index'] ? 1 : 0;
			$agent   = $roster['agents'][ $idx ];
			$turns[] = array(
				'agent_id' => $agent['id'],
				'speaker'  => $agent['name'],
				'role'     => $agent['role'],
				'avatar'   => $agent['avatar'],
				'color'    => $agent['color'],
				'voice'    => $agent['voice'],
				'tag'      => sanitize_text_field( (string) ( $item['tag'] ?? 'CABINA' ) ),
				'text'     => sanitize_text_field( (string) $item['text'] ),
			);
		}

		return $turns;
	}

	/**
	 * Diálogo especialista contextualizado por deporte, fase (pre/live/post) y pregunta del usuario.
	 *
	 * @param array<int, array<string, string>> $agents
	 * @param array<string, mixed>              $match
	 * @return array<int, array<string, string>>
	 */
	private static function build_specialist_dialogue( string $sport, string $phase, array $agents, array $match, string $user_prompt ): array {
		$local = $match['local'] ?: 'Equipo Local';
		$away  = $match['visitante'] ?: 'Equipo Visitante';
		$score = $match['marcador'] ?: '0 - 0';
		$min   = $match['minuto'] ?: 'En vivo';
		$liga  = $match['liga'] ?: strtoupper( $sport );

		$a1 = $agents[0];
		$a2 = $agents[1];

		$make = static function ( array $ag, string $tag, string $text ): array {
			return array(
				'agent_id' => $ag['id'],
				'speaker'  => $ag['name'],
				'role'     => $ag['role'],
				'avatar'   => $ag['avatar'],
				'color'    => $ag['color'],
				'voice'    => $ag['voice'],
				'tag'      => $tag,
				'text'     => $text,
			);
		};

		if ( '' !== trim( $user_prompt ) ) {
			$q = sanitize_text_field( $user_prompt );
			return array(
				$make( $a1, 'AUDIENCIA EN VIVO', "¡Gran pregunta desde la transmisión de Sportsbet Parlay sobre \"{$q}\"! En este duelo de {$liga} entre {$local} y {$away} ({$score}, {$min}), el momento anímico está inclinando el ritmo en cada jugada." ),
				$make( $a2, 'RESPUESTA TÉCNICA', "Si lo miramos con datos sobre \"{$q}\": la clave estadística está en la eficiencia bajo presión. {$local} ha sido más sólido en los tramos decisivos, pero {$away} mantiene margen de ajuste si corrige las pérdidas no forzadas." ),
				$make( $a1, 'PULSO DE CABINA', "Exacto, Sofía y equipo: los próximos minutos van a confirmar si esa tendencia se sostiene hasta el cierre. Seguimos atentos aquí en directo para toda la comunidad de Sportsbet Parlay." ),
			);
		}

		$scripts = array(
			'futbol'    => array(
				'pre'  => array(
					$make( $a1, 'LA PREVIA', "¡Bienvenidos a la cabina de Sportsbet Parlay! Todo listo en {$liga} para el choque estelar entre {$local} y {$away}. Ambiente eléctrico y alineaciones confirmadas para un partidazo." ),
					$make( $a2, 'CLAVE TÁCTICA', "Ojo al duelo en la medular: {$local} promedia 1.92 goles esperados (xG) en casa, pero {$away} castiga muy bien las espaldas de los laterales cuando recupera en bloque medio." ),
					$make( $a1, 'PRONÓSTICO PREVIO', "Si el primer gol cae antes del minuto 25, vamos a tener un partido abierto de ida y vuelta. ¡Abróchense los cinturones que ya arranca!" ),
				),
				'live' => array(
					$make( $a1, 'NARRACIÓN EN VIVO', "¡ATENCIÓN EN {$liga}! Marcador {$score} al minuto {$min} entre {$local} y {$away}. Recupera rápido en tres cuartos, filtra el pase al espacio y se levanta la tribuna." ),
					$make( $a2, 'LECTURA EN DIRECTO', "Tremendo ajuste del técnico: al adelantar la línea de presión 10 metros obligó a {$away} a jugar en largo. El índice de peligro en los últimos 15 minutos favorece claramente a {$local}." ),
					$make( $a1, 'MOMENTO CLAVE', "Se preparan variantes desde el banquillo para refrescar piernas en las bandas. ¡Cualquier pelota parada puede definir esta historia!" ),
				),
				'post' => array(
					$make( $a1, 'FINAL DEL PARTIDO', "¡Pitazo y cierre de telón en {$liga}! {$local} y {$away} nos regalaron un duelo intenso que terminó {$score}. ¡Qué espectáculo táctico vivimos en Sportsbet Parlay!" ),
					$make( $a2, 'BALANCE POST-JUEGO', "Los números explican el desenlace: mayor precisión en el último tercio y efectividad clave en las áreas. Este resultado sacude la tabla de posiciones de cara a la próxima fecha." ),
					$make( $a1, 'MVP DE LA JORNADA', "Sin duda la figura se lleva todos los aplausos por su liderazgo. Nos reencontramos en la próxima transmisión en vivo." ),
				),
			),
			'beisbol'   => array(
				'pre'  => array(
					$make( $a1, 'PLAY BALL PREVIO', "¡Saludos fanáticos del béisbol! Desde la cabina de Sportsbet Parlay ya calentamos motores para {$local} frente a {$away} en la {$liga}. Duelo de abridores de alto calibre hoy." ),
					$make( $a2, 'SABERMETRÍA', "El abridor de {$local} llega con efectividad por debajo de 3.10 y un slider devastador ante bateadores derechos, mientras la tanda central de {$away} lidera en velocidad de salida." ),
					$make( $a1, 'CLAVE DEL JUEGO', "Quien controle el tráfico en las bases en las primeras tres entradas y preserve su bullpen corto se llevará la victoria hoy." ),
				),
				'live' => array(
					$make( $a1, 'EN EL DIAMANTE', "¡Batazo profundo por todo el jardín central! Seguimos en vivo en {$liga}: {$local} vs {$away}, pizarra {$score} en la {$min}. ¡El estadio es un hervidero!" ),
					$make( $a2, 'ANÁLISIS BULLPEN', "El conteo de pitcheos ya supera los 85 lanzamientos y la recta perdió dos millas. Es el momento exacto para traer al preparador especialista y buscar el doble play." ),
					$make( $a1, 'TURNO DECISIVO', "Corredores en posición anotadora con dos outs; cada lanzamiento ahora vale oro en esta entrada." ),
				),
				'post' => array(
					$make( $a1, 'OUT 27 · FINAL', "¡Se acabó el encuentro en {$liga}! Pizarra definitiva {$score} entre {$local} y {$away} en un compromiso digno de postemporada." ),
					$make( $a2, 'RESUMEN ESTADÍSTICO', "El bullpen respondió sin permitir libertades en los dos últimos innings y el bateo oportuno con corredores en base marcó la diferencia definitiva." ),
					$make( $a1, 'CIERRE DE CABINA', "Gran victoria que suma impulso en la tabla. Sigue todos los resultados y pronósticos aquí en Sportsbet Parlay." ),
				),
			),
			'tenis'     => array(
				'pre'  => array(
					$make( $a1, 'PREVIA PISTA CENTRAL', "¡Bienvenidos al tenis de élite en Sportsbet Parlay! En instantes saltan a la cancha {$local} y {$away} por el {$liga}. Duelo de estilos contrastantes." ),
					$make( $a2, 'ESTRATEGIA', "La clave será el porcentaje de primeros servicios y quién tome la iniciativa con la derecha invertida. En esta superficie, proteger el segundo saque evita quiebres tempranos." ),
					$make( $a1, 'PRONÓSTICO', "Se perfila un choque largo con intercambios eléctricos desde el fondo de la pista." ),
				),
				'live' => array(
					$make( $a1, 'PUNTO A PUNTO', "¡QUÉ DEJADA MILIMÉTRICA! En vivo desde el {$liga}, {$local} frente a {$away} con marcador {$score} ({$min}). ¡El público aplaude de pie!" ),
					$make( $a2, 'CLAVE EN CANCHA', "Fíjate cómo está restando dos pasos dentro de la línea de fondo para quitarle tiempo de reacción al sacador. Esa presión mental está forzando errores no forzados en el revés." ),
					$make( $a1, 'MOMENTO CUMBRE', "Juego de máxima tensión: sostener este turno de servicio puede abrir la puerta definitiva al set." ),
				),
				'post' => array(
					$make( $a1, 'GAME, SET & MATCH', "¡Final en la pista central del {$liga}! {$local} y {$away} cerraron un partidazo con tanteador {$score}." ),
					$make( $a2, 'BALANCE POST-PARTIDO', "La solidez en los puntos de quiebre salvados y el 74% de puntos ganados con el primer servicio inclinaron la balanza en el tramo decisivo." ),
					$make( $a1, 'CIERRE ATP/WTA', "Actuación magistral que mueve el ranking mundial. Volvemos en la próxima ronda." ),
				),
			),
			'formula-1' => array(
				'pre'  => array(
					$make( $a1, 'PARRILLA DE SALIDA', "¡Motores encendidos en Sportsbet Parlay! Todo listo para {$match['title']} en la {$liga}. Los equipos ultiman reglajes de alerón y temperatura de frenos." ),
					$make( $a2, 'TELEMETRÍA PREVIA', "La temperatura de pista exige máxima gestión del neumático medio. Con dos zonas DRS consecutivas, la estrategia a dos paradas con undercut agresivo gana fuerza." ),
					$make( $a1, 'SEMAFORO LISTO', "Una buena tracción en la curva 1 definirá quién lidera el aire limpio en el primer stint." ),
				),
				'live' => array(
					$make( $a1, 'VUELTA A VUELTA', "¡SE ABRE EL DRS EN RECTA PRINCIPAL! Seguimos en directo {$match['title']}: {$local} frente a {$away} ({$score} · {$min}). ¡Adelantamiento al límite en la frenada!" ),
					$make( $a2, 'ESTRATEGIA PIT WALL', "Mira los parciales del sector 2: está ganando tres décimas por vuelta con goma fresca. Si el rival no entra en la próxima vuelta, el undercut quedará consolidado." ),
					$make( $a1, 'ALERTA DE CARRERA', "Bandera amarilla breve en el sector 3 ya despejada; ritmo demoledor rumbo a las vueltas finales." ),
				),
				'post' => array(
					$make( $a1, 'BANDERA A CUADROS', "¡Cae la bandera a cuadros en {$liga}! {$local} y {$away} protagonizaron una batalla estratégica espectacular ({$score})." ),
					$make( $a2, 'TELEMETRÍA FINAL', "La gestión térmica del eje trasero en el último stint y una parada en boxes de 2.2 segundos fueron determinantes para asegurar el podio y los puntos clave del campeonato." ),
					$make( $a1, 'CIERRE PIT WALL', "El mundial se pone al rojo vivo. Sigue la tabla de pilotos actualizada aquí en Sportsbet Parlay." ),
				),
			),
		);

		return $scripts[ $sport ][ $phase ] ?? $scripts['futbol']['live'];
	}
}
