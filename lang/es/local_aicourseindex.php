<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Spanish strings for AI Course Index.
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['assistant_description'] = '<p>Soy {$a}, un asistente de IA. Ayudo en algunos cursos a partir de sus materiales. Lo que escribo puede contener errores.</p>';
$string['assistant_lastname'] = '(asistente de IA)';
$string['pluginname'] = 'AI Course Index';
$string['privacy:metadata:ai_provider'] = 'Los plugins de IA para cursos envían lo que necesitan para responder (por ejemplo, una discusión del foro) y fragmentos de los materiales del curso al proveedor de IA configurado en el subsistema de IA de Moodle.';
$string['privacy:metadata:ai_provider:prompt'] = 'El texto enviado, que puede citar lo que escribieron los alumnos, con sus nombres sustituidos si el ajuste del sitio está activado.';
$string['privacy:metadata:course'] = 'Lo que comparten los plugins de IA sobre cada curso: las notas del profesor para el asistente.';
$string['privacy:metadata:course:usermodified'] = 'El profesor que cambió las notas por última vez.';
$string['privacy:metadata:log'] = 'Registro de las llamadas a la IA de los plugins de IA para cursos y de las decisiones del profesorado sobre lo que prepararon.';
$string['privacy:metadata:log:action'] = 'Qué ocurrió (responder, publicar, descartar...).';
$string['privacy:metadata:log:prompt'] = 'El texto enviado a la IA, que puede citar la pregunta de un alumno (con los nombres sustituidos si el ajuste del sitio está activado) o la pregunta con la que un profesor probó el asistente. Se borra pasado el tiempo que fija el sitio (30 días por defecto).';
$string['privacy:metadata:log:response'] = 'La respuesta de la IA, que se borra con el texto enviado.';
$string['privacy:metadata:log:timecreated'] = 'Cuándo ocurrió.';
$string['privacy:metadata:log:userid'] = 'El profesor que decidió, o que probó el asistente.';
$string['setting_assistant_heading'] = 'El asistente';
$string['setting_assistant_heading_desc'] = 'El nombre y la foto del asistente de IA: el usuario que firma lo que publican por sí solos los plugins de IA para cursos. Su apellido es siempre "(asistente de IA)", y lo que publica dice siempre que es una IA.';
$string['setting_assistantname'] = 'Nombre';
$string['setting_assistantname_desc'] = 'Aparece como su nombre, y en sus notas y notificaciones. Vacío = Tiko.';
$string['setting_assistantpicture'] = 'Foto';
$string['setting_assistantpicture_desc'] = 'Su foto de perfil: una imagen cuadrada PNG, JPG o GIF. Vacía = Tiko el zorro.';
$string['setting_intro'] = 'AI Course Index es la base común de los plugins de IA para cursos (AI Forum Pro): lee los materiales del curso con los que responden, guarda las notas del profesorado, el usuario del asistente de IA y el registro de llamadas a la IA, y quita los nombres de los alumnos antes de enviar nada a la IA. Estos ajustes valen para todos ellos. Por sí solo no hace nada, y se ofrece tal cual, sin ninguna garantía (GNU GPL v3 o posterior).';
$string['setting_logretention'] = 'Guardar el texto enviado a la IA';
$string['setting_logretention_desc'] = 'Cuánto tiempo guarda el registro el texto enviado a la IA (lo que escribieron los alumnos, con los nombres sustituidos si ese ajuste está activado) y la respuesta de la IA. Después se borran; se conservan la fecha y lo que ocurrió. 0 = guardarlos siempre.';
$string['setting_redactnames'] = 'No enviar los nombres de los alumnos a la IA';
$string['setting_redactnames_desc'] = 'Antes de enviar al proveedor de IA lo que escribieron los alumnos, se sustituyen su nombre, su correo, su nombre de usuario y su número de ID por [STUDENT].';
$string['source_empty'] = 'Sin texto';
$string['source_error'] = 'No se ha podido leer';
$string['source_hidden'] = 'Oculto a los alumnos: no se usa';
$string['source_link'] = 'Un enlace: lee el nombre y la descripción, no la página a la que apunta';
$string['source_media'] = 'Vídeo, audio o imagen: no puede verlo ni escucharlo';
$string['source_ok'] = 'Leído';
$string['source_ok_fragments'] = 'Leído ({$a} fragmento(s))';
$string['source_scanned'] = 'PDF sin texto (¿escaneado?): no puede leerlo';
$string['source_summary'] = 'Lo que puede leer {$a->name}: {$a->total} actividades y archivos; {$a->problems} que no puede leer y {$a->links} enlace(s) cuya página no abre';
$string['source_unsupported'] = 'Un tipo de archivo que no sabe leer';
$string['task_clean_log'] = 'Borrar del registro los textos antiguos enviados a la IA';
$string['task_refresh_indexes'] = 'Actualizar los índices de los materiales de los cursos';
