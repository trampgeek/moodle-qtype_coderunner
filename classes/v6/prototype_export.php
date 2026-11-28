<?php
// This file is part of CodeRunner - http://coderunner.org.nz
//
// CodeRunner is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// CodeRunner is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with CodeRunner.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Writing prototypes as a Moodle XML file both CodeRunner versions can read.
 *
 * @package   qtype_coderunner
 * @copyright 2026 Richard Lobb, The University of Canterbury
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_coderunner\v6;

use local_coderunner_manager\prototype;
use local_coderunner_manager\prototype_repository;

/**
 * **One file, read two ways (decision 36).** There is no CodeRunner 5 export
 * and no CodeRunner 6 export; there is a prototype export, and each version
 * reads the half it understands.
 *
 * *What CodeRunner 5 reads.* Each prototype becomes **one prototype question**
 * with its chain resolved into it (`prototypetype` 2, `coderunnertype` the
 * prototype's name, every inherited field set). It needs that because
 * `get_prototype()` looks a single name up among the prototype questions in
 * the bank and does not recurse, so 5.x inheritance is one level deep, and
 * `jobrunner.php` refuses a question whose prototype object is missing before
 * it looks at a single field. The recipient imports this file and then the
 * questions file, in that order, and the questions find their type by name.
 * This is the only place flattening happens: it is a property of a prototype
 * export and never of a question export (decision 33).
 *
 * *What CodeRunner 6 reads.* `<prototypeuuid>` and `<prototypechain>`, written
 * by {@see chain_transport}, which is where the question export's chain comes
 * from too. The resolved columns beside them are write-only to a 6.0 site: the
 * chain is the authority, and a file whose columns disagree with it -- a
 * hand-edited one -- is read from the chain.
 *
 * Neither half can see the other. A 5.x site reads only the names in its own
 * `extra_question_fields()`, so the two CodeRunner 6 elements are invisible
 * there; a 6.0 importer reads the chain and ignores the columns.
 *
 * **What it costs, since the file carries both:** about twice the size.
 * Measured on the development site, `python3_scratchpad` is 245 KB of resolved
 * payload beside 242 KB of chain. What it buys is one emitter, one button, and
 * no question about formats that a question author has any way to answer.
 *
 * **A chain's definition is written once per file**, which comes free from
 * `chain_transport`'s per-file state: exporting a library whose prototypes
 * share ancestors does not repeat those ancestors' support files. On the
 * development site that is 24% of a whole-library export, nearly all of it one
 * prototype that four others inherit from.
 *
 * The resolved copy has no chain of its own, so a CodeRunner 5 recipient's
 * copy diverges as soon as a parent is edited here. A 6.0 recipient's does
 * not: it is matched by uuid and updated as a new version.
 *
 * The resolved half is deletable in one piece when phase 4 drops the legacy
 * columns, which is what leaves this class holding both.
 */
class prototype_export {
    /** @var int What CodeRunner 5 stored for a user-defined prototype. */
    private const USER_PROTOTYPE = 2;

    /**
     * @var string The one template parameter language that needs no evaluating:
     *      the text already is the JSON document. Twig is rendered in process
     *      and the rest on the sandbox server.
     */
    private const NO_PREPROCESSOR = 'None';

    /**
     * The whole Moodle XML file for one prototype.
     *
     * @param prototype $prototype the prototype to write.
     * @param prototype_repository|null $repo the repository to read through.
     * @return string the file's contents.
     */
    public static function file(prototype $prototype, ?prototype_repository $repo = null): string {
        return self::file_for([$prototype], $repo);
    }

    /**
     * The whole Moodle XML file for a selection of prototypes.
     *
     * **One `qformat_xml` for the file**, because that object is what
     * `chain_transport` keys its per-file state by: it is how the second
     * prototype to need an ancestor knows the first has already written it.
     * Giving each prototype its own format object would write every ancestor
     * once per selection, which for a library sharing a parent is that
     * parent's support files repeated per child.
     *
     * **Written in chain order, parents before children**, so that an importer
     * can take the file in document order: a child's `<parentuuid>` names a
     * prototype it has already seen. The selection's own order is not that
     * order -- the library page lists remotely-parented roots first and then
     * the tree, and in any case an author ticks boxes in whatever order they
     * like -- so it is sorted here rather than trusted.
     *
     * **The selection travels down to `chain_transport`**, which is the only
     * thing that tells a built-in asked for by name from a built-in that
     * happens to be an ancestor. The first is the file's subject and is
     * carried; the second is left to the receiving site, which has its own
     * (decision 34).
     *
     * @param prototype[] $prototypes the prototypes to write.
     * @param prototype_repository|null $repo the repository to read through.
     * @return string the file's contents.
     */
    public static function file_for(array $prototypes, ?prototype_repository $repo = null): string {
        $repo ??= new prototype_repository();
        $format = new \qformat_xml();
        $selectedids = array_map(fn($prototype) => $prototype->id, array_values($prototypes));

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n";
        foreach (self::in_chain_order($prototypes, $repo) as $prototype) {
            $xml .= self::question($prototype, $repo, $format, $selectedids);
        }
        $xml .= "</quiz>\n";

        return $xml;
    }

    /**
     * The selection, ancestors before descendants.
     *
     * Depth within the whole prototype tree, which orders a selection
     * correctly however it was made: a prototype's ancestors are all shallower
     * than it, so sorting by depth puts any that are also selected ahead of
     * it. Prototypes at the same depth keep the order they arrived in, which
     * is the library page's, so a file's questions read in the order the author
     * saw them ticked.
     *
     * Ancestors that are *not* selected need no place here. They travel as
     * definitions inside `<prototypechain>`, where they are already root-first.
     *
     * @param prototype[] $prototypes the selection.
     * @param prototype_repository $repo the repository to read through.
     * @return prototype[] the selection, shallowest first.
     */
    private static function in_chain_order(array $prototypes, prototype_repository $repo): array {
        $ordered = array_values($prototypes);
        $depths = [];
        foreach ($ordered as $i => $prototype) {
            // The chain includes the prototype itself, so its length is the
            // depth plus one; only the ordering matters, not the offset.
            $depths[$i] = count($repo->chain_prototypes($prototype->id));
        }

        // A stable sort, so that equal depths keep the selection's order:
        // PHP's sort is stable since 8.0, which this plugin requires.
        uasort($depths, fn($a, $b) => $a <=> $b);

        return array_map(fn($i) => $ordered[$i], array_keys($depths));
    }

    /**
     * The one `<question>` element, support files included.
     *
     * Written through `qformat_xml::writequestion()` rather than by hand, so
     * that the element set is whatever the importer at the far end expects and
     * cannot drift from it. The question type's own `export_to_xml()` sees
     * `prototypetype` 2 and leaves the columns exactly as they are built here,
     * which is what the legacy branch of that method is for.
     *
     * The support files are the one thing the reused writer cannot produce:
     * it looks in `qtype_coderunner/datafile` under the question's own id, and
     * a prototype's files live in the manager's area under its version's. They
     * are spliced into the `<testcases>` element the writer always emits,
     * which is where CodeRunner 5 reads a question's files from. They are the
     * **merged** set, inherited files included, since the point of the resolved
     * copy is that it inherits nothing.
     *
     * **The CodeRunner 6 half is spliced in beside them**, before the closing
     * tag, and asked for by prototype id rather than left to
     * `export_to_xml()`: that method writes the chain for a question's
     * `prototypeid` column, which this question data deliberately leaves null
     * because a local id means nothing in a shareable file. So the chain is
     * requested here explicitly, through the same `chain_transport` the
     * question export uses and with the same format object, which is what
     * makes the per-file deduplication cover a whole selection.
     *
     * @param prototype $prototype the prototype to write.
     * @param prototype_repository $repo the repository to read through.
     * @param \qformat_xml $format the format doing the writing.
     * @param int[] $selectedids every prototype in the selection, so that a
     *      built-in among them is carried rather than skipped.
     * @return string the question element.
     */
    private static function question(
        prototype $prototype,
        prototype_repository $repo,
        \qformat_xml $format,
        array $selectedids = []
    ): string {
        $questiondata = self::questiondata($prototype, $repo);
        $xml = $format->writequestion($questiondata);

        $files = $repo->support_files_for($prototype->id);
        if ($files) {
            $closing = "    </testcases>\n";
            $at = strpos($xml, $closing);
            if ($at !== false) {
                $xml = substr($xml, 0, $at) . $format->write_files($files) . substr($xml, $at);
            }
        }

        $chain = chain_transport::write_for_prototype($prototype->id, $format, $repo, $selectedids);
        if ($chain !== '') {
            $at = strrpos($xml, '</question>');
            if ($at !== false) {
                $xml = substr($xml, 0, $at) . $chain . substr($xml, $at);
            }
        }

        return $xml;
    }

    /**
     * The question data a resolved chain makes, as a V5 prototype question.
     *
     * @param prototype $prototype the prototype to write.
     * @param prototype_repository $repo the repository to read through.
     * @return \stdClass question data, as the export path expects it.
     */
    private static function questiondata(prototype $prototype, prototype_repository $repo): \stdClass {
        $resolved = $repo->chain_for($prototype->id)->resolve();
        $version = $prototype->currentversion;

        $options = (object) self::columns($resolved);
        $options->coderunnertype = $prototype->name;
        $options->prototypetype = self::USER_PROTOTYPE;
        $options->prototypeid = null;
        $options->overrides = null;
        $options->testcases = [];
        // Core's exporter walks the answers of whatever it is given, and a
        // question loaded from the database always has the list, empty or not.
        $options->answers = [];

        return (object) [
            'id' => 0,
            'contextid' => $repo->file_contextid($prototype),
            'qtype' => 'coderunner',
            'name' => get_string('legacyprototypename', 'qtype_coderunner', $prototype->name),
            // A prototype question's text is not the text of a question: it is
            // the documentation an author reads in the Details panel, which is
            // exactly what legacy_converter::documentation() read back out of
            // it when such a question became a prototype.
            'questiontext' => $version?->documentation ?? '',
            'questiontextformat' => $version?->documentationformat ?? FORMAT_HTML,
            'generalfeedback' => '',
            'generalfeedbackformat' => FORMAT_HTML,
            'defaultmark' => 1,
            'penalty' => 0,
            'idnumber' => '',
            'options' => $options,
        ];
    }

    /**
     * Every CodeRunner 5 column a prototype question carries, resolved.
     *
     * The registry's fields take their resolved value, since the point of a
     * flattened prototype is that it inherits nothing. Six of the exported
     * columns are not registry fields and are handled apart: `coderunnertype`
     * and `prototypetype` say what this question *is*, the two CodeRunner 6
     * columns mean nothing on a 5.x site, `templateparamsevald` is a cache,
     * and `answerboxcolumns` is defunct -- written at the value the built-in
     * prototypes carry, rather than omitted, because a missing element imports
     * as an empty string into an integer column.
     *
     * @param question_settings $resolved what the chain resolves to.
     * @return array column name => value.
     */
    private static function columns(question_settings $resolved): array {
        global $CFG;

        $columns = ['answerboxcolumns' => 100, 'templateparamsevald' => null];

        // Not autoloadable: questiontype.php is outside classes/, so the class
        // exists only if something required it. A web request has, and cron has
        // not, and this class must not depend on its caller.
        require_once($CFG->dirroot . '/question/type/coderunner/questiontype.php');

        $fields = \qtype_coderunner::extra_question_fields_static();
        array_shift($fields);
        foreach ($fields as $name) {
            if (array_key_exists($name, $columns)
                    || in_array($name, ['coderunnertype', 'prototypetype', 'prototypeid', 'overrides'], true)) {
                continue;
            }
            $field = field_registry::get($name);
            if ($field->resolves_to_one_value()) {
                $columns[$name] = $resolved->get($name);
            }
        }

        return $columns + self::collected_columns($resolved);
    }

    /**
     * The four columns CodeRunner 5 took whole from a question's prototype.
     *
     * Template and UI parameters are collected from every layer of a chain
     * rather than resolved to one value, and the two kinds cannot be flattened
     * by the same rule.
     *
     * **Template parameters are a program, not a document.** Only the language
     * `None` means the text already *is* the JSON; Twig is rendered in process
     * against the attempt's seed, and every other language is evaluated on the
     * sandbox server. So the run time evaluates each layer in its own language
     * and merges the *results* (`question.php::evaluate_parameter_layers()`),
     * which an export cannot do: it has no seed, no sandbox, and no business
     * baking one attempt's values into a question type meant to be reused.
     *
     * That leaves three cases. No layer contributes, and there is nothing to
     * carry. **One** layer contributes, and its parameters, language and
     * per-try flag are carried verbatim -- sound whatever the language, because
     * nothing is combined; this is all but the rarest chain. **Two or more**
     * contribute, and combining them is only possible where no evaluation
     * stands in the way, which means every one of them is `None`. Anything
     * else is refused, because a CodeRunner 5 question type holds one set of
     * parameters in one language and there is no honest way to reduce two
     * programs to that.
     *
     * **UI parameters are a document**, so merging them is sound, but a layer
     * counts only if the UI plugin in force at that point in the chain is the
     * one finally resolved: parameters meant for the graph UI must not be
     * handed to Ace. That is the rule `evaluate_merged_ui_parameters()`
     * applies, and the merge is the same `merge_json()` the run time uses, so
     * neither can drift from it.
     *
     * @param question_settings $resolved what the chain resolves to.
     * @return array column name => value.
     * @throws \qtype_coderunner_exception if two layers' parameters would have
     *      to be evaluated to be combined.
     */
    private static function collected_columns(question_settings $resolved): array {
        return self::template_parameter_columns($resolved)
            + ['uiparameters' => self::merged_ui_parameters($resolved)];
    }

    /**
     * The three template parameter columns, flattened.
     *
     * @param question_settings $resolved what the chain resolves to.
     * @return array column name => value.
     * @throws \qtype_coderunner_exception where combining would need evaluating.
     */
    private static function template_parameter_columns(question_settings $resolved): array {
        $contributors = [];
        foreach ($resolved->layers_of('templateparams') as $layer) {
            if (trim((string) $layer['value']) !== '') {
                $contributors[] = $layer;
            }
        }

        if (!$contributors) {
            // The language cannot matter: empty parameters are never evaluated.
            return [
                'templateparams' => '',
                'templateparamslang' => self::NO_PREPROCESSOR,
                'templateparamsevalpertry' => 0,
            ];
        }

        if (count($contributors) === 1) {
            $only = $contributors[0];

            return [
                'templateparams' => (string) $only['value'],
                'templateparamslang' => self::language_of($only),
                'templateparamsevalpertry' => self::pertry_of($only),
            ];
        }

        $merged = '';
        foreach ($contributors as $layer) {
            $lang = strtolower(self::language_of($layer));
            if ($lang !== '' && $lang !== strtolower(self::NO_PREPROCESSOR)) {
                // The identifier and its placeholders, not a rendered
                // message: qtype_coderunner_exception passes them to
                // get_string() itself.
                throw new \qtype_coderunner_exception(
                    'legacyprototypeunmergeableparams',
                    (object) ['source' => $layer['source'], 'lang' => self::language_of($layer)]
                );
            }
            $merged = $merged === ''
                ? (string) $layer['value']
                : \qtype_coderunner_util::merge_json($merged, (string) $layer['value']);
        }

        return [
            'templateparams' => $merged,
            // Merged documents are JSON as they stand, whatever the layers
            // called their language, and nothing is left to evaluate.
            'templateparamslang' => self::NO_PREPROCESSOR,
            'templateparamsevalpertry' => 0,
        ];
    }

    /**
     * Every layer's UI parameters, merged, root first.
     *
     * @param question_settings $resolved what the chain resolves to.
     * @return string the merged document, or '' if no layer has any.
     */
    private static function merged_ui_parameters(question_settings $resolved): string {
        $uiplugin = strtolower((string) ($resolved->get('uiplugin') ?: 'ace'));
        $merged = '';

        foreach ($resolved->layers_of('uiparameters') as $layer) {
            if (trim((string) $layer['value']) === '') {
                continue;
            }
            $set = $layer['layer'];
            $layerui = $set->has('uiplugin') ? strtolower((string) $set->get('uiplugin')) : $uiplugin;
            if ($layerui !== $uiplugin) {
                // Written for a different UI, and the resolved one would not
                // know what to do with them.
                continue;
            }
            $merged = $merged === ''
                ? (string) $layer['value']
                : \qtype_coderunner_util::merge_json($merged, (string) $layer['value']);
        }

        return $merged;
    }

    /**
     * The language a layer writes its template parameters in.
     *
     * @param array $layer one entry from layers_of('templateparams').
     * @return string the language, or the no-preprocessor default.
     */
    private static function language_of(array $layer): string {
        $set = $layer['layer'];

        return $set->has('templateparamslang')
            ? (string) $set->get('templateparamslang')
            : self::NO_PREPROCESSOR;
    }

    /**
     * Whether a layer asks for its parameters to be evaluated on every try.
     *
     * @param array $layer one entry from layers_of('templateparams').
     * @return int 1 or 0.
     */
    private static function pertry_of(array $layer): int {
        $set = $layer['layer'];

        return $set->has('templateparamsevalpertry') ? (int) $set->get('templateparamsevalpertry') : 0;
    }
}
