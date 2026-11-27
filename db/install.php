<?php
// This file is part of CodeRunner - http://coderunner.org.nz/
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
 * Extra install code for the CodeRunner question type.
 */

function xmldb_qtype_coderunner_install() {
    // Nothing to do. This used to install the CodeRunner 5 prototype
    // *questions* through update_question_types(); the built-in prototypes are
    // now rows of local_coderunner_manager's tables, created by that plugin's
    // own installer from this plugin's db/builtin_PROTOTYPES.xml.
}
