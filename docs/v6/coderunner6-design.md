# CodeRunner 6: Separating questions from prototypes

Richard Lobb · 2 November 2026 (v2, prototype ids)

**Draft for comment.** I am investigating the idea that CodeRunner prototypes stop being stored as Moodle questions and become first-class objects created, edited and managed through a separate "prototype manager" interface. This document outlines how that might be achieved and how we might transition to the new design. I am inviting comments, criticisms and suggestions on the proposal.

## 1. Background

The concept of a question prototype emerged when CodeRunner was first developed by merging two separate Moodle plugins that respectively ran Python and C programs, with Java and MATLAB looming as potential needs. I wanted question authors to be able to edit the so-called "template" code that defined how different questions executed. Since I was writing a question-type plugin, I decided to use the existing Moodle question editor to edit the templates as well. I called the "thing" that was being edited - essentially the template plus supporting fields like template parameters, support files and sandbox controls - a "question prototype". But a question prototype is not a complete question: it can't be executed; some of its fields, such as the test cases and the answer, are completely ignored; while its question text field is not the text for a question but is the documentation to be displayed to a question author in the "Details" field.

Storing prototypes as Moodle questions has caused major headaches throughout CodeRunner's history. Moodle is not designed to have dependencies between questions, which has caused issues for us in maintaining the plugin as Moodle itself evolves. It has also been a constant source of problems for question authors plagued by missing or duplicate prototypes.

The aim of this proposal is to stop storing prototypes as Moodle questions and to manage them separately.

**A note on terminology.** A prototype is best thought of as an *uninstantiated question*. It defines how questions of its kind are displayed, run and graded, while each actual question supplies its own instance data: question text, test cases, answer and so on. In that sense the old name "question prototype" remains apt, and this document keeps it. The issues in the current design arise not from calling a prototype a question but from storing it in the question bank as a Moodle question, which Moodle assumes is always complete, self-contained and usable in quizzes.

## 2. Summary of the proposal

The proposal is to pull out the prototype management into a separate plugin through which question authors create, edit and manage their prototypes. Prototypes would no longer reside in the question bank, although during the transition period the old prototypes would remain as hooks into the prototype manager.

The redesign gives us the opportunity to support a richer UI. Inheritance can go deeper than today's two layers: a prototype can derive from another prototype, replacing only the fields it wants to change. A question then derives from its prototype in the same way, adding its own instance data such as question text, test cases and answer.

In the redesign, the question-authoring form no longer has a *Customise* checkbox with its associated semantics that a question either inherits from a prototype or doesn't. Instead, every prototype field starts out inherited: an author overrides only what they need to change and all other fields continue to be inherited. Most of the prototype fields remain hidden during normal question editing - the question author needs to expand a section of the form to edit prototype fields.

Questions and child prototypes refer to their prototype directly, by its identity, instead of finding it by name every time they run. This removes the "missing prototype" and "duplicate prototype" errors, keeps questions working when they or their banks are moved or shared, and lets a course use prototypes from other courses.

Existing questions must keep behaving exactly as they do now. The migration plan in section 10 converts existing prototypes to the new form.

## 3. How CodeRunner works today

Today a prototype is an ordinary CodeRunner question with an *is\_prototype* flag set. Every CodeRunner question names its prototype in the *Question type* field (for example python3), and at run time CodeRunner finds the prototype question with that name and fills in the fields the question has not set.

**Two kinds of prototype.** Built-in prototypes (19 of them, such as python3, c\_program, java\_class) ship with the plugin and are loaded into the site's system-level question bank. User-defined prototypes, such as python3\_scratchpad from the *ucquestiontypes* collection, are questions that an author has saved with the prototype flag on, in any question bank.

**Inherited and non-inherited fields.** The question's extra fields fall into two groups:

- *Inherited* (15 fields): the template, is-combinator flag, grader, language, Ace language, use-Ace, sandbox, CPU and memory limits, sandbox parameters, result columns, UI plugin, test-splitter regex, multiple-stdins flag and prototype extra. These come from the prototype unless the author ticks *Customise*. When customised, all the inherited fields are copied into the question and can be overridden by the question author, but the connection to the prototype is then essentially broken - subsequent changes to the prototype have no effect on the question, except for a few subtleties that don't concern us here.
- *Non-inherited* (about 25 fields): answer, answer preload, global extra, template parameters and their language and evaluation options, UI parameters, penalty regime, all-or-nothing, precheck and hide-check, answer box size, attachments settings, feedback display and give-up options. These always belong to the question. The prototype has no say in them, so a course cannot, for example, set a course penalty regime once or set the Ace editor to dark mode.

**Merging rules.** Three of the question fields are merged with the template fields regardless of whether the question is customised or not. Template parameters and UI parameters are merged key by key, the question winning. Support files are merged by filename, the question winning.

**Finding the prototype.** Prototypes are searched for by name, searching the system question bank and in every question bank of the question's own course. If it finds none, or more than one with the required name, the question is broken. Only the latest version of the prototype question is used, so editing a prototype instantly changes every question that depends on it, including questions in quizzes already attempted.

**Template parameters.** Template parameters allow a single prototype to serve many different but similar roles. python3\_scratchpad recognises about 75 parameters. Their defaults live in a KNOWN\_PARAMS table inside the template code, and a few defaults are switched by quiz tags. Authors set parameters as raw JSON and are dependent on the question text of the prototype to correctly document the types and semantics of all template parameters.

## 4. Problems with the current design

**For question authors**

- The *Customise* checkbox reveals a large panel of template and sandbox fields at once, which is daunting even for experienced users, let alone newcomers.
- There is no way to see which values came from the prototype and which are the question's own.
- To make a small variant of a prototype (say, scratchpad with Matplotlib functionality enabled) the choices are to copy the whole prototype, or to set the same template parameters by hand in every question.
- Settings that a course would want to fix once, such as the penalty regime, cannot be set by a prototype at all.
- Template parameters are undocumented JSON at the point of use. Typos and type errors are caught only if the template checks for them.

**For prototype authors**

- A prototype is edited in the ordinary question form, which was designed for questions. Its documentation must be written as question text. Some fields, like the answer and the test cases, have no meaning for a prototype.
- The large number of fields available to the prototype author is confusing, even to relatively experienced users. It can be very difficult to understand the implications of some of the fields. It is nearly impossible to infer from the current UI how to write a prototype that uses a combinator template grader, for example.
- Managing prototypes is error prone. Missing prototype or duplicate prototype errors are common/. Authors are often confused by the fact that changing the name of a prototype breaks all the questions that use it. The automatic prototype name changing that occurs when a prototype is duplicated is a similar source of confusion.

**For administrators and course coordinators**

- A question works only if exactly one prototype of its name is visible from its course. Moving or sharing a question bank, copying a course, or importing a second copy of a prototype can silently break hundreds of questions.
- Moodle 4.6 and 5.x moved question banks into activity modules and allowed sharing between courses. Prototype lookup had to change dramatically to accommodate the change and it is still not possible for one course to share prototypes in a different course in the way that questions can be shared.
- Prototypes appear in question lists, reports and bulk operations as if they were questions.

**For maintainers**

- There is lots of special-case code to switch behaviour depending on whether or not a “question” being edited, saved, duplicated or executed is a prototype.
- Changes to Moodle's question bank, versioning or sharing often impact CodeRunner in unexpected ways because some of the "questions" in a bank are really prototypes on which other questions depend.

## 5. Proposed architecture

The essential change is that prototypes stop being stored as Moodle questions. We use the term *prototype manager* for the code that handles the creation, editing and general management of prototypes. The question then is: where does the prototype manager code go?

We considered three options:

1. Within the question type plugin, as at present, but with major refactoring to manage prototypes in a separate subsystem of the plugin.
2. Within a separate *qbank* plugin (an existing but little used Moodle API for question bank management code).
3. Within a separate *local* plugin (an existing Moodle option for any plugin that doesn't fit any of the existing plugin APIs).

Each option had advantages and disadvantages, but Moodle's backup and restore API settles the choice. Question types and qbank plugins get called per question and can add data only to each question's backup. There is no course-level call that can be used to backup more-global data, such as a course's library of prototypes. Only local and admin tool plugins can also attach data to the course (see *Backup and restore* in section 9).

The proposal is therefore a local plugin alongside the question type plugin and the CodeRunner behaviour plugin. Authors would reach the manager via the existing *CodeRunner management* page, which every course already links to for users with the qtype/coderunner:management capability. Its prototype section already holds the prototype usage report. Later, some of the other support scripts on that page (bulk tester, question browser, attempt downloads, analytics, cache purge) might move into the manager plugin, leaving the question type plugin to deal only with questions.

**Storage.** Prototypes will live in the manager's own DB tables, which it will backup itself. The list of inheritable fields will be defined once, in code, as a registry giving each field's type, merge rule and editing-form section. Each prototype version will store its overrides as a single JSON document (a native DB column type), so adding or changing an inheritable field needs no schema change.

For questions, the question\_coderunner\_options table is restructured. Once the old columns are dropped in a later release, it holds just the question id, the id of its prototype, a few instance fields such as the sample answer, and an overrides JSON document. Test cases keep their own table. Although questions and prototypes live in different tables, their overrides are recorded in the same form – a JSON document of overriding values – so one piece of code handles both inheritance within the prototype chain and inheritance by a question from its prototype. There is a significant migration cost, however, since every question's options are converted to JSON, and existing SQL and scripts reading the option columns must query the JSON instead.

The upgrade risk is mitigated by making the migration additive. The JSON is added as a field to the question\_coderunner\_options table, and the old columns are not dropped until a later release. During migration this allows new resolved settings to be checked against old ones before switching over, and also provides redundancy to help with any migration issues or a need to revert settings.

We considered keeping the options table as it is, with a null column meaning inherited. The migration would be smaller, but most columns would be null, the field list would be held both in code and in the table, and questions and prototypes would record inheritance in two different ways.

## 6. The new prototype model

In the new model a prototype is an *uninstantiated question*. It holds the fields that define how a question is displayed, compiled, executed and graded, but none of the fields that make up a particular question instance. Thus a question's fields fall into two categories:

1. Instance fields, which belong to the question itself: question name, question text, general feedback, default mark, test cases, answer preload and sample answer.
2. Inheritable fields, which come from the prototype chain unless the question overrides them: template, template parameters, grader, sandbox, UI, UI parameters, global and prototype extra, which test case fields are used, etc.

Prototypes have an optional parent and multistep inheritance is allowed. The value of a particular question's prototype component is dynamically determined when the question is loaded by traversing the inheritance chain from the root to the question, with each layer being able to override any subset of the fields with its own values.

```text
Prototype chain (each layer sets only what it changes; the question gets the sum)

python3              built-in, site     template, grader, language, sandbox, time and memory limits
  ↓
python3_scratchpad   site               combinator template and grader, scratchpad UI, ~75 parameter defaults
  ↓
cosc131_scratchpad   course (example)   penalty regime, 2 s CPU limit, one parameter: pylint off
  ↓
Your question        question bank      question text, test cases, answer, one parameter override

Effective settings → comes from
  Template               python3_scratchpad
  Language, sandbox      python3
  Grader                 python3_scratchpad
  UI plugin              python3_scratchpad
  Penalty regime         cosc131_scratchpad
  CPU time limit         cosc131_scratchpad
  Template parameters    merged, key by key
  Question text          question
  Test cases             question
  Every other field      the nearest layer that set it
```

Read from the top: each prototype refers to its parent and overrides a few fields. The question defines the fields for its particular instance and can optionally override any of the prototype fields. The effective settings are what CodeRunner actually runs, with the layer each value came from. Today python3\_scratchpad is a standalone prototype; it is drawn here as a child of python3, which it could become.

**What a prototype holds**

- A name that no other prototype in its course or at site level has, and an optional parent prototype, which it refers to by id.
- A stable identifier (a random strings such as a UUID), created with the prototype and kept through export, backup and restore, so that copies of the same prototype in other courses or on other sites can be recognised.
- A scope: the course it belongs to, which for a site-wide prototype is the site (front page) course. Scope decides who can edit it, who is offered it and which backups carry it (see *Scope, sharing and versions*).
- Values for any subset of the inheritable fields (never instance fields such as question text or test cases). A field it leaves unset passes straight through from its parent.
- A one-sentence summary, shown in the prototype picker, and full documentation for authors, shown in the question form once the prototype is chosen. Together they replace the current method of using the prototype “question text” as documentation.
- Optionally, definitions of its template parameters (below).
- Support files.

**Referring to a prototype.** Each question stores the id of its prototype, and each child prototype the id of its parent, so running a question never involves looking anything up by name. A prototype's name is the label authors see, and what imports use to match prototypes from elsewhere; renaming a prototype changes nothing else. Because questions refer to their prototype directly, the manager can always tell which questions depend on a prototype, and refuses to delete one that is still in use.

**Extras.** *Global extra* and *prototype extra* are both general-purpose fields that a template can read. Global extra was initially added to CodeRunner for use as test data shared by all of a question's test; it was not inheritable. *Prototype extra* was added later to give more flexibility and allow inheritance from the prototype. In the new design both are inheritable, so they differ only by convention: prototype extra is normally set by a prototype and global extra by a question. Both keep their names, since existing templates use both. Each test case's own *extra* field remains instance data.

**Test case fields.** A prototype can say which test case fields its questions use: test code, standard input, expected output and extra template data. The question form shows only those, so a write-a-function prototype can hide standard input, a write-a-program prototype can hide the test code, and a prototype whose combinator grader computes its own results can hide the expected output. A question can still reveal a hidden field, and a field that already holds data is always shown. Like any other setting, these are inherited and can be overridden.

**Inherit or override.** Each field at each layer is either inherited or overridden. In storage, an absent value means inherited and any present value, including an empty string, is an override. Today a blank inherited field is turned into null, so an author cannot deliberately set a prototype's value to empty; under the new rules they can.

**How values combine (starting from the root of the prototype chain).**

| Field | Rule when a layer sets it |
| --- | --- |
| Template, grader, sandbox, language, limits, penalty regime and most others | Replaces the inherited value |
| Template parameters | Merged key by key, starting at the root, the later layer winning (today's rule, applied at every layer) |
| UI parameters | Merged key by key, the later layer winning |
| Support files | Merged by filename, the later layer winning |

**Instance, inheritable and prototype fields.** A question holds its instance fields and, optionally, overrides of any inheritable field. A prototype holds values for inheritable fields, plus a few fields that describe the prototype itself. Inherited values are resolved when a question is instantiated (i.e. when a student starts a quiz attempt that uses it), so a change to a prototype reaches all its questions when they are next instantiated. Once a question has been instantiated changes to the prototype have no effect unless a regrade is initiated. This is consistent with how Moodle treats question edits when a quiz question slot is set to *Always latest*, but if a slot is locked to a particular question version, its prototype is not locked with it.

Instance fields belong to questions alone. Today's prototypes carry test case and answer fields that are simply ignored; in the new design prototypes do not have them.

**Moving questions between question types.** The two *what depends on this* reports carry a checkbox column and a *With selected* action, so an author can move a whole course's questions off a question type from the usage report, or named questions from the per-course drill-down. Only **direct** dependants are offered: a question that depends through a child question type is a question of the child's type, and moving it would take it off the type its author chose. Every stored version of a moved question moves with it, so that none is left behind on the old type and deleting that type afterwards — which is usually the reason for moving them — cannot break a question's own history. The capability asked is the one in the *question's* course, not in the question type's: managing a type that some questions use is not permission to change them. Before the move the preview lists the resolved settings that differ between the two types, as a warning and not a gate — every move changes something, or there would be no reason to make it, and whether a question still runs depends on the sandbox, so the remedy it points at is the bulk tester. See decision 39.

**Managing the questions of a question type.** The per-course question list carries two further verbs beside the reparenting above: *Move to another bank*, which moves the selected questions into a chosen question bank category, and *Delete*, which deletes them. **Only that page offers them**, and the course-level report offers the type change alone: a selection spanning courses has no sensible single destination bank, and a course's tick says nothing about which of its questions depend through a child question type, so a delete there would leave some behind with nothing on the page to say which. Together they answer what reparenting alone cannot — what to do with the questions of a question type that has been given up on, rather than replaced. Both work on whole question bank entries, every stored version together, for reparenting's reason: a question half-moved or half-deleted is worse than one left alone. Both are core's own operations underneath, `question_move_questions_to_category()` and `question_delete_question()`, so that moving a question across contexts carries its files and renames a clashing idnumber, and so that a question somebody has attempted is hidden rather than deleted, exactly as it would be from the question bank's own pages. The destination is chosen through core's own `question_category_selector`, the chooser the question bank's *Move to* uses: the categories grouped under their bank, indented by their place in the tree and counted, and enhanced into a search-by-name field. Every bank the author may add questions to is offered, which is core's own test for the same menu, with the questions' own bank first — and since the destination is a category, it may be another category of that same bank. The per-question list is **paginated as the question bank is**, and for the bank's reason: *Select all* ticks the boxes of one page, and one page's worth of checkboxes is a post that PHP will read whole — an unpaginated page would silently drop the surplus past `max_input_vars` and act on whichever part of the selection survived. See decision 42.

**Testing a prototype.** A prototype is tested the same way as at present: by running questions that use it. For a new prototype the author writes a question or two that use it and checks them in the question editor, as today. For a change to an existing prototype, the bulk tester runs over the questions that depend on it, directly or through children. We could consider allowing prototypes to have references to designated test questions, but they would remain ordinary questions in a question bank.

**One editor, two frames.** Because the inheritable fields are most of what both the prototype editor and the question editor show, their editor is defined once, as a component in the prototype manager. This component is embedded in both the editors. The question editor adds the instance fields; the prototype editor adds parent, scope, documentation, parameter definitions and change history.

A prototype's documentation takes over the role its question text plays today: help for question authors, shown in the question form.

**Help and language.** Text in the forms comes from three places. Labels and help for CodeRunner’s own fields remain Moodle language strings, shown with the usual help icon in both the question form and the prototype editor, as today. The summary, documentation and parameter descriptions of the built-in prototypes that ship with CodeRunner are also language strings, so they can be translated through AMOS like the rest of the plugin; copying a built-in turns them into ordinary text in the copy. Prototypes written by users have their summary, documentation and parameter descriptions written by the author, in their own language, just like question text.

**Interaction with Moodle's question versioning.** Moodle's question versioning system knows nothing of prototypes. Instance fields stay under Moodle's versioning; inherited fields (template, grader, sandbox, parameters and so on) do not.

With Moodle's question versioning, every edit results in a new question version. Although Moodle reloads a question definition on each request, the definition is that of the question version that was extant when the student started the attempt. Thus fixes to question wording do not propagate into live quizzes unless a regrade is performed.

Changes to a prototype behave in the same way in the proposed new system. When an attempt starts, CodeRunner records the version of each prototype in the question's chain; every later page load, Check or review of that attempt uses those versions. A prototype change therefore reaches new attempts immediately, but does not reach attempts already in progress, or finished ones, unless they are regraded. During a regrade CodeRunner refreshes the recorded versions to the current ones. It can recognise a regrade because Moodle rebuilds the attempt's first step as a writable step that keeps its existing database id, whereas ordinary page loads use read-only steps. That is an internal Moodle convention rather than a documented API, so a unit test must guard it.

**Parameter definitions (not in the ****i****nit****ial** **release**** ****- adde****d later****).** The new system will potentially offer a more type-safe approach to template parameters than just raw JSON, although the JSON is still there under the hood. A prototype may declare its template parameters: name, type (yes/no, number, text, choice, JSON), default, a one-line description and a display group. A child prototype can change a default, hide a parameter or add new ones. By default (for new question) the question form shows only the parameters this question overrides, as labelled controls instead of a JSON box. *Show all parameters* expands the full list, grouped, with inherited defaults greyed and a filter box. Unknown names are flagged on save.

For existing questions and prototypes, raw JSON remains available. Parameters evaluated by Twig or Python at run time, i.e. those with a Preprocessor language set, still work as at present but are shown as code, not as controls.

In existing prototypes, the meanings, types and defaults for template parameters are not formally specified, so cannot be extracted and converted into the new labelled controls during an upgrade. The above approach to parameter definitions is therefore optional and affects only the displayed question authoring form: with or without them, the controls' values become the same merged JSON at run time. Without definitions, parameters are edited as raw JSON, as now.

A prototype author who wants labelled parameter controls rather than a JSON box, will need to write the definitions by hand. When labelled parameters are being used, the generated JSON will include all merged parameters including their defaults. The prototype author will need to ensure that the default values in the parameter definitions match any defaults currently within the template code or remove the defaults from the code altogether.

**What multilevel inheritance offers.** Subtypes could give question authors a friendlier interface to a general-purpose prototype. The parent might still use template parameters so that one template could serve many purposes; a subtype might then set the parameters that suit one kind of question, so authors choose a type instead of having to explicitly set parameters. For example:

- Write-a-function and write-a-program subtypes of python3\_scratchpad. python3\_scratchpad\_function would show the test code and hide standard input; python3\_scratchpad\_program would do the reverse and set *isfunction* to false, so that authors no longer have to remember to do so. The two files variants would then derive from these.
- A matplotlib subtype of python3\_scratchpad that changes the defaults of all the plotting-related parameters.
- Graph questions, with directed graphs, undirected graphs and state machines as subtypes of one graph prototype, each presetting the graph UI parameters. Today directed\_graph and undirected\_graph are separate built-in prototypes.
- Variants that need different support files rather than different settings, which today can only be made by copying. For example, python3\_files\_function and python3\_files\_program were created as copies of the python3\_scratchpad prototype with their own \_\_resulttable.py and \_prefix.py support files. But this has created maintenance issues: bug fixes or extensions to the original prototype have sometimes not been propagated into the file question types. As subtypes they would override only the two support files that distinguish them from the python3\_scratchpad question type and bug fixes to the scratchpad question type would be automatically inherited.

A further possibility might be to use Twig's own inheritance mechanism ({% extends parent %}), which would give more flexibility in inheritance of templates, but this is not something to be included in the initial redesign.

**Limits.** Prototype inheritance chains have no tight depth limit, since nothing technical requires one: resolved settings are cached, so depth costs nothing at run time. Instead the prototype editor warns when a new prototype would make a chain deeper than about four levels, a threshold that could be a site-wide setting, and a generous hard limit, say 20, guards only against runaway data. Attempts to introduce inheritance cycles would be disallowed. Every screen that shows a resolved value also shows which layer it came from.

**Site defaults.** At the root of every chain sits a single *Site defaults* prototype. It holds values that today are scattered across code and admin settings, such as the default sandbox, penalty regime and answer box size. It can be edited only by site administrators and cannot be deleted. It is shown in a chain only when it is the source of a value. Built-in prototypes such as python3 derive from it.

It is the *only* prototype with no parent, so the chain is a tree and not a forest, and the prototype editor enforces that: every other prototype must name a parent, and Site defaults is told it has none rather than offered a menu. The editor's parent menu offered *None (a root prototype)* until 27 November 2026, which was the only way a second root was ever created; a root bypasses whatever an administrator has set in Site defaults and falls back to the field registry's compiled-in defaults, which is not a choice the editor should have been making available.

## 7. What question authors will see

For most authors the job stays the same: pick a prototype, write the question text, write the tests. What changes is that every other setting is potentially visible and editable with all inherited values greyed, and labelled with where they came from.

**Creating a question.** The *Question type* menu becomes a pair of menus, reading as a sentence — *From* ‹course› *use* ‹prototype›. The second is the picker proper; the first says whose library it offers.

The **prototype menu** lists prototypes in tree order and **indented by depth**, so a child sits under its parent and the shape of the library is visible without a bespoke control. For the author's own course it holds two groups by scope, *This course* then *Site*, so a course's own prototypes come first and the built-ins stay available without changing anything else. For any other course it holds that course's prototypes alone. On a new question it starts at *Choose…*: nothing is preselected, neither the first entry nor the most recently used. A grouped native select carries it — `selectgroups`, which is what Moodle's own question category selector is — giving real option groups, a menu beside its label with the current value showing in it, and a native select's keyboard type-ahead.

The **course menu** lists *This course*, then every other course that owns prototypes and in which the author may manage CodeRunner questions. It is drawn **only when it would hold more than one entry**, so an author with rights in a single course never sees it and the common case is one menu. *Site* is not one of its entries: site prototypes are always on offer, as the second group of the *This course* list. The built-ins are site-scope, so a course that writes most of its questions directly on `python3` would otherwise be changing course on the ordinary path.

Choosing a course rebuilds the form, and the prototype menu then holds that course's prototypes, starting at *Choose…*. Coming back to a scope that holds the current selection restores it rather than asking for it again. **A question's existing prototype is always offered**, whatever the author's rights in the course that owns it: the course menu defaults to that course, and where the author may not browse it, that scope offers the one prototype the question already uses. The same rule governs saving — the capability is checked on changing the reference, not on keeping it (see *Prototypes from other courses*) — so editing such a question's text never forces a change of its type.

The chain of the *selected* prototype is shown below the pair as a breadcrumb — *python3 › python3\_scratchpad › cosc131\_scratchpad* — with its one-sentence summary, rather than repeating every ancestor on every row. The full tree belongs in the prototype library (see *What prototype authors will see*), where browsing the structure is the actual task and there is room for it. Drawing one inside the dropdown would need a custom combobox, which is the largest accessibility risk in the project for a view whose only job is to pick one item.

The library is expected to grow: much of what template parameters do today should become separate prototypes, so that writing a function and writing a program are two question types rather than one type with an `isfunction` parameter. A Python course never touches the C or Java prototypes, and should not have to read past them. How well indentation and the two groups hold up at that size is better judged on a site with real child prototypes on it than in advance, and is worth revisiting then. The author then writes the question text, test cases and sample answer, as now. The full documentation for the prototype is available, collapsed by default, in the question form once a prototype has been chosen.

**The prototype editor's *Inherits from* is the same control, and the same code.** A prototype may inherit from another course's prototype exactly as a question may be built on one (see *Prototypes from other courses*), so the editor draws the same pair of menus over the same library, and the component that draws them belongs to the prototype manager — the question type requires the manager, so only the manager can hold something both forms use. Two differences are the caller's: the leading option is *No parent*, which is a real answer rather than an unanswered field, and a prototype is never offered itself or any of its own descendants, which would make a cycle. A parent in a course the author may not build on is refused on save, by the rule that governs a question's prototype: the capability is checked on changing the reference, not on keeping it.

**The form.** The question text, test cases, sample answer and answer preload are open at the top. Everything else sits in collapsible sections, closed by default:

1. Template and result table
2. Template parameters (open when the question overrides any)
3. Grading and penalties, the grader among them
4. User interface and attachments, including the answer box size
5. Support files
6. Test case fields
7. Sandbox, languages and limits
8. Extras (global extra and prototype extra)

Revised on 26 November 2026 at the author's request, after writing questions with the form. This
is the **prototype editor's** order, and the question form was changed to match it: section 8 has
always said the editor shows the same sections as this form, and in fact each form kept its own
list, which had drifted. Both now walk `form_section::cases()`, so the order exists in one place.
The editor shows all of this except the question's own fields, and adds *This change* at the end.

Within it, four things moved or were renamed because an author could not find them. The template
comes first and its parameters follow it, rather than the parameters leading. The grader left the
template section, since what a grader does is grade. The template section says *result table*, so
that `resultcolumns` can be found, and the user interface section says *attachments*, because they
are in it. Support files moved up beside the user interface, a question's files being something an
author touches while writing it. Three labels changed with them: *Student answer* became *Student
answer UI* and now precedes the UI parameters that qualify it, *Rows* became *Student answer
rows*, and the sandbox section's *Parameters* became *Sandbox parameters*.

**The sandbox menu is gone from both forms.** Jobe has been the only workable sandbox for years,
so the choice was clutter. The field is still resolved, stored and read by the run time, and the
code supporting more than one sandbox stays; only the control went. A layer that already overrides
it keeps what it has, because the write path treats a field the form does not ask about as one the
form says nothing about.

Inside a section, an inherited field is shown greyed with a small label such as *from python3\_scratchpad*. Clicking it makes it an override: the field turns normal, is marked as changed, and gains a *Revert to inherited* button. A section header shows how many overrides it holds (for example *Template parameters · 3 changed*), so a closed section never hides a change.

**Template parameters** (in versions after 6.0) show only the ones this question overrides, as labelled controls with their descriptions, when the prototype defines them. *Show all parameters* expands the full list with inherited defaults greyed. The same rule applies to every section: overridden fields are shown, inherited ones are one click away. A *Show as JSON* switch gives today's text box for those who prefer it.

**Changing a question's prototype** keeps its overrides. The form highlights any override that now duplicates the new prototype's value or refers to a parameter the new prototype does not define.

**Promoting overrides to a prototype.** When an author has customised a question and wants to reuse it, *Make prototype from this question* creates a child prototype holding exactly those overrides and can re-point the question at it. This replaces today's practice of turning a question into a prototype by flipping a flag.

**What disappears.** The *Customise* checkbox, prototype questions in question lists and quizzes, and the "prototype missing" and "multiple prototypes" errors: questions refer to their prototype directly, and the manager refuses to delete a prototype still in use.

**Students** see no change. Questions render, run and grade exactly as before.

## 8. What prototype authors will see

Prototype authors get a workspace of their own instead of the question form.

- **Library view.** The current course's prototypes and the site prototypes, plus any from other courses that this course's questions use, drawn as a tree from the built-ins down, with each one's course, owner, version and number of dependent questions and child prototypes.
- **Editor.** The same field sections as the question form, with the same inherited and overridden states, plus tabs for documentation, template parameter definitions, support files and change history, and a usage summary: how many child prototypes, questions, courses and quizzes depend on the prototype, with a link to the usage report. A *Resolved* view lists every field's effective value and the layer it came from.
- **Usage report.** A separate page, extending today's *Prototype usage* script. It shows the tree of child prototypes and the questions that depend on the prototype, directly or through children, grouped by course and bank, with which fields each one overrides, and with counts, filtering, paging and download. It can also list quizzes with attempts that started before a given version, as candidates for a regrade, and run the bulk tester on any selection. Users see details only for courses they can access, and counts for the rest. Dependents are found by query when the page is opened; nothing is stored.
- **Make a child prototype.** One action creates an empty child of any prototype the author can use. The author then overrides only what differs. Building cosc131\_scratchpad on top of python3\_scratchpad means setting a handful of parameters, not copying a 185 KB prototype.
- **Test before publishing.** Edits are saved as a draft. Before publishing, the author can run the bulk tester over every question that depends on it, directly or through children, and over any designated test questions. The dependents count is shown beside the publish button.

Combinator template graders, per-test templates, custom graders and sandbox parameters all remain, but question authors meet them only when they open the advanced sections of a question.

**Permissions.** To start with, the existing qtype/coderunner:management capability would suffice to control who can view, create and edit course prototypes. Using a prototype from another course, for a question or as the parent of a child prototype, needs the same capability in that course. **Editing** a site-level prototype stays with site administrators; **reading** one does not, since every course depends on it and an author choosing a prototype has to see what it sets -- the editor shows a non-admin every field of a site prototype, read-only, which section 9's export rule relies on. (This sentence read "Site-level prototypes stay with site administrators" until 9 December, which contradicted section 9 and was implemented as a flat refusal in edit.php, making the builtinreadonly notice unreachable. The author's ruling is that section 9 was right.) A finer-grained set of capabilities, for example separating viewing, creating and editing prototypes shared across courses, is a possible future change.

## 9. Scope, sharing and versions

**Scope.** Each prototype has a scope: the course it belongs to. A site-wide prototype belongs to the site (front page) course and is called a site prototype. All prototypes are stored in the prototype manager's own table; scope only records which course is responsible for each. Scope decides who can edit it (see *Permissions*), which authors are offered it in the prototype picker, and which backups carry it. It plays no part in running a question, because each question refers to its prototype by id.

In the current version of CodeRunner under Moodle 5, a question can use any prototype in any question bank of its course or in the front page's default shared bank. To keep that availability, a prototype belongs to a course rather than to one of its question banks, so an author never has to choose a bank for it, and the migration gives every existing prototype the scope of the course whose bank contains it.

**Names.** A name must be unique among a course's prototypes and the site prototypes taken together, so a course prototype can never shadow a site prototype, and an author never sees two prototypes of the same name for their own course. A new site prototype therefore needs a name that no course already uses. Different courses may use the same name, since the picker lists another course's prototypes under that course's name. Whenever a prototype would arrive with a name already taken (through restore, import, a new built-in in a CodeRunner release, or a move to site scope when its course is deleted), it is given a new name, such as cosc131\_scratchpad (2), and the user responsible, or for site prototypes the administrators, are notified. The migration does the same for any course prototype whose name matches a site prototype. Today such a pair already causes duplicate-prototype errors, so the health report lists them.

**Shared question banks.** A question refers to its prototype by id wherever it is used. So when a quiz in course A uses questions from a shared bank in course B, those questions use exactly the prototypes they use in B, and nothing needs to move.

**Prototypes from other courses.** An author can use a prototype from another course, for a question or as the parent of a child prototype, provided they can manage CodeRunner questions in that course. The same happens when a question is moved to a bank in another course: it keeps using the prototype it was written for. Such questions appear in the prototype's usage report like any other dependents, so its authors can see which courses an edit would affect, and the draft, bulk-test and publish steps cover them too. **A prototype is deleted with its course**, whoever else was using it, and the questions that were built on it then report themselves broken. That reverses this section's earlier rule, which moved such a prototype to site scope and notified the administrators; the author's objection on 25 November 2026 is that anything shared out of a course stops being shared when the course is deleted, and that a shared thing outliving its course would be the surprising behaviour. See decision 35.

**Versions: a change history, with attempts pinned.** Prototypes do not use Moodle's question versioning. Instead they keep a git-style change history, and each attempt records its prototype versions (i.e. the versions of the prototypes in its prototype chain) current when it started (see *Interaction with Moodle's question versioning*). The history works like this:

- Every save is recorded automatically as a new version, with author and time. Each version is stored complete, as a separate database record; the field-by-field differences between versions are computed for display, not stored. The author of the change can optionally add a commit message. **A save that changes nothing records nothing**: a version whose every field matches the one before it is an entry that says *No fields changed*, which tells an author nothing and invites them to wonder what they missed, so the editor declines it and says so. What counts as a change is everything a version stores — the parent, the overrides, the summary, the documentation and the support files — and it is one definition, shared by the guard and by the history's own description of each version, so the history cannot hold a version it is unable to describe. A rename is not among them, because a name belongs to the prototype rather than to its versions; renaming is saved without recording a version.
- **A prototype has at most one draft, and it always relates to the published version.** Publishing a version therefore ends any draft outstanding against the prototype, whoever asked for the publish: the author's own *Save as new version*, a CodeRunner upgrade or *Reinstall built-in types* rewriting a built-in they were editing, the prototype importer adding a version, or the redundant-support-files script. Leaving the draft was the original behaviour of the three that act on an author's behalf, and it was wrong — the draft is then older than the published version, the editor opens a draft in preference to the published version and will not open any earlier version while one exists, so the author saw stale content with no sign of what had arrived, and publishing it reverted the install or import that overtook it. Because a discard loses unfinished work, **each of them names what it discarded**, in its notification, its cron log or its output. Decided on 27 December 2026, on the author's objection that a draft relating to a superseded version is a state that should not exist.
- New question attempts use the latest version of each prototype in the prototype chain. Existing attempts keep the versions they started with until they are regraded.
- Any earlier prototype state can be viewed, compared with the current one, or **opened in the editor**. Opening it writes nothing: the form fills with that version's content, with the commit message offered as *Restored the content of version n* for the author to edit, and saving appends it as a new version like any other edit. So nothing is ever lost, and the author's own message explains the change rather than a message the system wrote. **This is Moodle's model for question versions**, where the history offers *Edit* on a past version and there is no restore action at all, and it was chosen on 30 November for that reason: it is the one every CodeRunner author already knows. It replaced a *Restore* button that saved the moment it was pressed and then left the author in front of a *Save as new version* button — so pressing that, which looks like exactly what the page is asking for, recorded a second version containing nothing.
- Because each attempt records its prototype versions, reviewing an old attempt shows the prototype as it stood when that attempt ran.

**Pushing a fix to attempts in progress.** When publishing a new version, the author can opt to apply it to attempts still in progress, for example to fix a template bug during a live test. The publish page shows how many attempts in which quizzes would be affected and lets the author choose the quizzes. CodeRunner then updates the prototype versions recorded in those attempts, so each student's next page load, Check or submission uses the fixed version; nothing is rerun, so it costs no sandbox load. Marks already earned are not changed: Checks made before the push keep the results and penalties they got, so one attempt may contain results graded under two versions. That is why this is opt-in, and why finished attempts are never changed this way: for them, a regrade remains the only route. Each push is recorded in the prototype's history. 

**Storage and performance at scale.** Pinning an attempt to its prototype versions stores a reference, not a copy. Take a class of 1400 students, each sitting 20 quizzes of 30 CodeRunner questions: 840,000 question attempts. The costs are:

- *Per attempt:* one short step variable in the first step, holding the id and version number of each prototype in the chain (such as 412@7, 37@41). It sits alongside the \_mtrandseed, \_STUDENT, \_QUIZ and template-parameter values that CodeRunner already stores per attempt, so per-attempt storage barely changes.
- *Per prototype version:* one record in the manager's change history, stored once however many attempts use it. Most of it is the template, around 20 KB for python3\_scratchpad, so even hundreds of saves a year come to just a few megabytes per site.
- *Support files:* stored once per version through Moodle's file API, which de-duplicates by content hash. A version that leaves a file unchanged adds only a file record, not another copy of the file; a changed file is stored once, not per attempt.
- *Time:* each page load reads the attempt's version ids and fetches the resolved settings from a Moodle application cache keyed by those ids, so all attempts on the same versions share one entry. A cache miss resolves the chain once, reading a handful of rows. Today get\_prototype() already runs a database query on every page load, so this should be no slower.

The one cost that grows over time is the change history itself, and it grows with the number of prototype edits, not with the number of students or attempts. It is assumed that courses will have relatively few prototypes – say at most 20 or so – so even if prototypes are edited many times the total storage cost is still only of the order of tens of megabytes. All the same, to restrict growth over time there will be a *Prune prototype history* script on the CodeRunner management page, like the existing script for removing old question versions, that prunes prototype change history back to the last N versions plus any that are still in use.

**Export and import.** There is **one** Moodle XML format, and it is Moodle's own. A question's XML carries its overrides, its prototype's name and its prototype's stable identifier, and the definition of every prototype in its chain. Nothing is added to Moodle's import or export pages: no `qformat` plugin, no extra radio button, no new plugin of any kind. Questions are exported from Moodle's own *Export* page, from a question's *Export as Moodle XML* action, or from the bulk export of selected questions — all three call the question type's `export_to_xml()` — and imported from Moodle's own *Import* page, which calls `import_from_xml()`.

**A chain's definition is written once per file**, in the first question that needs it; questions later in the file that share the chain reference it by identifier alone. Repeating it would repeat its support files, and python3\_scratchpad's come to around 150 KB, so a two-hundred-question export would be unusable. The importer can rely on the ordering because Moodle parses a file in document order in a single pass, writing nothing while it parses, and then walks the same list in the same order to save it. So `import_from_xml()` caches each definition it meets, and the first question to be saved creates the prototype while the rest adopt it.

**On import there is nothing to choose**, and nothing is offered. The import asks one question of each imported question — *can it find the question type it needs?* — and answers it in this order, amended by decision 37:

1. a prototype **in this course** with that identifier, then one at **site scope**;
2. a prototype of that **name**, in this course or at site scope;
3. failing both, the **definition the file carries** is added, each layer resolved the same way so that one already here is adopted rather than copied;
4. failing all of those, the import reports the missing prototype as an error, and with Moodle's default *Stop on error* setting it stops before anything is saved, so no broken questions are created.

**A match at step 1 or 2 ends the matter, and the carried chain is not examined at all.** There is nothing there to examine: the question resolves through the *local* prototype's chain, so what the file said about its ancestry describes a tree the question is no longer in. A step 2 match is warned about, naming both identifiers; a step 1 match is warned about if the settings differ, naming both versions.

**Resolution is confined to what the question's own course can see** — its course and the site — and never reaches a third course. A question pointed at another course's prototype tracks that course's edits and dies with it, since decision 35 deletes a course's prototypes with the course.

**Only two things are refused**, and neither is a disagreement between the file and this library. A question whose identifier the file does not define and this site does not have, which in practice is a question built on a **deleted built-in** — *Reinstall built-in types* is the remedy. And an ancestor of a prototype that has to be *created* being neither in the file nor here, since rooting the orphan would silently change what every question beneath it resolves to; a layer adopted from this library brings its own ancestry, so the file's account of it is never consulted. A recipient who did not want the prototypes deletes them afterwards, which the deletion guards make safe. That is also why the publisher is asked nothing, which is the next point.

**Flattening a question is not offered.** Three formats were agreed on 22–23 November — reference only, include prototypes, flatten — and all three are gone. Reference only and include prototypes are the same format, since a file that carries the chain behaves as a reference whenever the recipient already has it. Flatten does not survive its own argument: it was there to let a publisher withhold a reusable type, but a flattened question contains every resolved field of the chain, so nothing is withheld. The recipient has merely lost the layering, and one click of *Make prototype from this question* rebuilds the type. The one place a resolved chain genuinely is needed is CodeRunner 5, and that is a prototype export rather than a question export.

**CodeRunner 5 compatible prototype export.** A site may stay on CodeRunner 5 for a while and still want a question type being developed here — RoboTurtle is the case that raised it. The questions themselves need no special export: a 6.0 question file **already is** a valid 5.x file, because `question_type::import_from_xml()` iterates the *importing* site's `extra_question_fields()`, so a 5.x site never looks for `prototypeid`, `overrides` or a chain definition, and reads the forty-odd legacy columns as it always did. What a 5.x site cannot do is build the prototype from them: `get_prototype()` looks a single name up among the prototype questions in the bank and does not recurse — 5.x inheritance is one level deep — and `jobrunner.php` refuses a question whose prototype object is missing before it looks at a single field. (`set_inherited_fields()` is tolerant of a missing prototype, so such a question authors and displays; it is running that fails.)

So the recipient needs **a prototype question**, which makes this a prototype export: the question's chain resolved into a **single prototype question** (`prototypetype` 2, `coderunnertype` the leaf's name, every inherited field set, `prototypeid` and `overrides` omitted). The recipient imports that file and the questions file, and the questions find the prototype by name — which is how ucquestiontypes and a set of questions are distributed today. **Prototype-only export comes free from the same emitter**, with no questions attached.

The transformation belongs on the CodeRunner 6 side rather than in a stand-alone script shipped to CodeRunner 5 sites. Four reasons, in order of weight. The recipient needs **no new code at all**: an ordinary Moodle question import, where a script would have to be shipped to, trusted by and run on each receiving site — and a site still on 5 is the one least likely to run an ad-hoc script. The knowledge exists only here: resolving a chain, telling instance fields from inherited ones, reading an overrides document are all CodeRunner 6 notions, and reimplementing them outside is the second resolution path decision 1 forbids. The code is already written — `prototype_chain::resolve()` and `legacy_converter::question_columns()` are this transformation, and `export_to_xml()` already resolves by name and nulls inherited fields, so what is missing is only emitting the prototype as a prototype question. And it is deletable in one piece in phase 4, where a separate script would be a second artifact with its own versioning against several CodeRunner 5 releases.

The resolved prototype has no chain of its own, so the recipient's copy diverges as soon as a parent is edited here.

**There is one prototype export file, not two (decision 36).** The resolved CodeRunner 5 payload above and the CodeRunner 6 chain travel in the same file, by the same trick the question export already uses one level down: a 5.x site reads only the names in its own `extra_question_fields()`, so `<prototypeuuid>` and `<prototypechain>` are invisible to it, and a 6.0 site reads the chain and ignores the resolved columns, which for it are write-only. Only the *importer* differs — on 5.x it is Moodle's ordinary question import and needs no code from us at all, and on 6.0 it is the manager's own import page. So the format needs no choosing, there is no radio button, and the file is called *Export XML* rather than named after either version.

Three things were weighed and are recorded because the file is bigger for it. **The duplication is about 2×**: measured on the development site, `python3_scratchpad` is 245 KB of CodeRunner 5 payload beside 242 KB of chain, and a 24-prototype library export comes to roughly 7 MB. That buys one emitter, one button and no question a teacher cannot answer. **A compressed CodeRunner 6 format was considered and is not a format at all** — it is `chain_transport`'s rule that each definition is written once per file, which already exists and costs nothing to reuse; on the development site it saves 24% of a whole-library export, and the whole saving is `python3_scratchpad` being written once instead of five times, since the ancestors that would otherwise repeat are the built-ins and *Site defaults*, which this section already excludes. **And a prototype file can be fed to Moodle's own question import on a 6.0 site**, which is the obvious thing to try: core offers `import_from_xml()` no way to say *handled, no question wanted* — a falsy return means *not my type*, which ends in `xmltypeunsupported` and, under the default *Stop on error*, aborts the import — so such a file is recognised in `save_question_options()` instead, where the prototype is matched **by uuid**, making the mistake idempotent: an existing prototype gains a version, a new one is created once, and nothing collides by name. What is left behind is one stray prototype question per prototype, which already renders with the banner saying it defines nothing, and which is cleanup rather than damage. (`$result->notice` must not be used to say so: core returns from `importprocess()` inside its own loop when a question type sets it, abandoning the rest of the file while reporting success.)

**What is selectable.** The library page carries a checkbox per row with *Select all* and *Select none*, and one *Export selected* button; there is no per-row export button. The checkbox is governed by whether exporting the row would produce something a recipient needs, and **not** by whether the viewer may edit it — export is a read, and the content is already readable: the editor shows a non-admin every field of a site prototype, and a question export already carries the definitions of non-builtin site prototypes. So *Site defaults*' checkbox is disabled, with its reason beside it as the Delete button's already is, because flattened it arrives as a type called *Site defaults* that defines nothing. Built-ins have one, because a recipient on an older CodeRunner 5 may lack a type a later release added. **And *Select all* selects all of them**, as that control does everywhere else in Moodle: leaving the built-ins out was tried and withdrawn, because the common export is one prototype and its descendants, a whole library is rare, and a control that visibly does not do what it says costs more than the bytes it saves.

**Comparing a prototype against a file compares what the file can carry**, not what the database holds, and this cost two bug reports before it was stated. The XML text round trip trims and, as XML 1.0 requires of any parser, normalises `\r\n` to `\n`, so a stored summary ending in a space and documentation typed into a browser as CRLF are both unrepresentable in a file: comparing bytes reports an unchanged prototype as changed, for ever. The overrides are exempt, travelling as JSON whose escaping the parser never reads as whitespace at all. **The support files are part of the content compared**, not an optimisation to be skipped: `python3_scratchpad` keeps nearly all of its behaviour in its files, so leaving them out means the prototype most likely to have changed is the one reported unchanged. It costs no file reads, since the incoming bytes arrive base64 and must be decoded anyway and the stored side is a content hash already.

Prototype libraries are distributed as these files and imported through the prototype manager. Importing a newer release of a library updates each prototype with a matching identifier by adding the incoming content as a new version, after showing the author what will change — and where the file and the library disagree about a prototype's content, the preview **asks**, per prototype: leave the copy here as it is, add the file's content to it as a new version, or import it as a separate question type under a free name and a new identifier. The three differ in what inherits: a new version reaches every question under the prototype, a separate type has no descendants at all, and leaving it alone changes nothing. A **built-in** answers the same question, with one difference — choosing *new version* splits it first, so CodeRunner's own copy stays on the site under a ` (stock) ` name and goes on being updated by each release, with the imported content as the layer over it. Writing onto an unsplit built-in would simply be undone by the next release.

**Where the file's identifier is one this site has never seen, the prototype is matched by its name instead**, and the same question is asked of it. This is not an edge case but the ordinary one: a non-builtin prototype's identifier is minted where the prototype is created, so `python3_scratchpad` migrated from CodeRunner 5 has a different one on every site that migrated it, all of them from a single distributed file that carried no identifier at all. Two sites can therefore never agree about such a prototype, and a mismatch between them is not evidence that the types differ — only that neither has seen the other's identifier. The weaker evidence shows up as a **weaker default**: a name match defaults to *leave the copy here as it is*, where an identifier match defaults to *new version*, so an unanswered name match writes nothing. **Neither answer ever rewrites an identifier.** Adopting the file's would repair one import at the cost of every peer that already knows this prototype by the identity it overwrote; the file is no more authoritative than the library receiving it, and an identity should not depend on which file arrived last. The cost is that the next release from the same source asks again, which is honest.

**And a prototype the author may not edit cannot be versioned from here.** Both lookups reach site scope from a course import, because both must — a name is unique across a course and the site taken together, and a question in a course resolves a site prototype as readily as its own — so the match may be a site prototype, which section 8 reserves to an administrator whatever the capability says. *New version* is then not among the answers offered, and is not acted on if it is posted anyway; the author may still import the content as a question type of their own, or ask an administrator to import it at site level.

**A stock copy is then CodeRunner's, and nobody else's to change.** It is read-only in the prototype editor — for administrators too, not merely for the authors who already saw a built-in read-only — and an import that lands on one is refused, saying so. The reason is not tidiness: splitting a stock copy would give a *python3 (stock) (stock)* and a third layer in the chain, and the change would reach nothing, because the layer above already overrides the fields anyone would customise and its value goes on winning. The edit that was meant is the prototype that inherits from it, which is the row still holding the plain name. A stock copy is recognised by decision 23 in reverse: a built-in's uuid is derived from its canonical name, so a built-in whose name does **not** derive to its own uuid has been renamed, and only a split renames one.

**A built-in is exportable when it is asked for**, and excluded only where it arrives as an incidental ancestor, which is what the exclusion above is for: `db/builtin_PROTOTYPES.xml` is the definition of the built-ins and is itself to become a prototype export, so a built-in that could not be exported on purpose was a missing feature and not a saving. And the library page carries a **Reinstall built-in types** action for a site administrator, a wrapper over the installer that puts back any built-in that has been deleted and brings the rest up to what the release ships. Without it a site that has deleted some of its built-ins has no route back: the installer is queued only when the prototype tables are empty or a question has no prototype id, so deleting *some* built-ins leaves neither true and not even a plugin upgrade restores them.

**Backup and restore.** Today, course prototypes are included in course backups automatically because they are questions. In the new version the prototype manager must implement Moodle's backup and restore API itself. A local\_ plugin cannot add its own checkbox to the backup form; instead its data is attached automatically to parts of the backup. The manager uses two of these attachment points:

- *Course:* all of the course's own prototypes, whether or not any question in the backup uses them, together with any ancestors they have outside the course, apart from built-ins.
- *Question:* any other prototype that a question in the backup needs, apart from the built-in ones that every site has. This covers user-written prototypes at site scope, such as a site-wide copy of python3\_scratchpad, which the receiving site may not have, and prototypes belonging to other courses, needed either by questions a quiz borrows from another course's shared bank or by questions that use another course's prototype directly. Each such prototype is written into the backup once, however many questions need it.

The question attachment point is needed because Moodle backs up the course before its activities, so at that stage it cannot know which questions the backup will contain. The questions are written last, once that is known.

**Questions from another course's shared bank.** When course A's quizzes use questions from a shared bank in course B, a backup of A contains copies of just those questions, not B's bank. Restored on another site, Moodle puts the copies into a new default bank in the restored course A and points A's quizzes at them, even if B has been restored there too, so the sharing is lost. (On the same site, if the user can view B's bank, Moodle points the quizzes back at the originals.) This is existing Moodle behaviour that CodeRunner cannot change, but the question attachment point ensures that the copies carry the prototypes they need from B and so keep working.

**Restoring prototypes.** Questions and prototypes in a version 6 course backup contain both the database id and the stable identifier of their parent. 

Within a specific course, the entities at the course attachment point - which includes all the course's own prototypes - are restored first. Questions within the course are attached to qbank activities and are restored *after* the course prototypes.

For each restored question, the database is searched for a prototype with the required UUID. If such a UUID is found and either (a) is at site level or (b) is in the same course or (c) we're restoring a course onto the same site as that on which the backup was made, the question is pointed at that prototype. If the prototype chain the question carries holds any versions the pointed-at prototype lacks, those versions are added to its history, so that an author can still see and restore them. (They are not needed to make an attempt resolve: an attempt is not pinned to a prototype version, and resolves against the current one.) The prototype chain is then discarded. The database id of the question itself is remapped by Moodle.

Otherwise the required prototype must have been shared from some other course on the source site or used a site prototype not present here. Restoring onto a different server, we can no longer ascertain whether cross-course sharing is permissible, since it depends on the permissions of individual course users. In this case we do not attempt to re-establish sharing. Instead, the prototype chain the question requires is reconstructed within the target course, with each prototype being allocated a new UUID since it must now necessarily be a clone of the original one (which may or may not eventually get restored onto the site in other backups). In this case the UUIDs are not used for linking - the source site's database IDs provide the mapping information.

The above is somewhat simplified. In reality, a question's prototype chains aren't directly available at the time each question is being restored. The question itself is processed by the qtype plugin but its corresponding prototype chain, which follows immediately after in the backup file (if not already included) is processed by the prototype manager plugin. Thus the qtype restore code links *no* question on the fly, even one whose UUID is already present. Two further reasons make that uniformity necessary rather than merely tidy: the backed-up prototype id must never be written through, being the source site's integer and so right only by accident on the same site; and when a question's data is read it is not yet known whether Moodle will insert it or match it to a question already in the target bank, in which case it keeps the prototype that question already has. Instead the linking step is deferred to a final *after_restore_question* function which runs synchronously at the very end of the restore process. It works through the references recorded during the walk -- and so only through the questions this restore actually created -- matching each to its prototype through the source site's database IDs, which are what defined the question -> prototype and prototype -> parent-prototype relationships. Late linking is safe because a question's prototype reference is deliberately excluded from the fingerprint by which Moodle recognises questions it already has. A question whose prototype is neither in the backup nor on this site keeps a null reference and reports itself broken, which is the intended outcome rather than one to paper over.

Legacy backups prior to CodeRunner Version 6 do not contain prototypes, UUIDs etc as first class objects. Rather, prototypes were *questions* and the mapping from a question to its prototype was based solely on the prototype name. When restoring a legacy backup, a prototype question is passed to the prototype manager for adding to the database, but a dummy question is also restored to act as a link into the prototype manager for users getting used to the new system. Since questions are restored in an arbitrary order, it is not possible to link questions to their prototypes on the fly. Linking is done by an ad-hoc post-restore task, run by cron, which attempts to match questions to their prototypes *by name only* and only within the same course or at site level. The same task is also the fallback for a version 6 backup, queued if the final linking pass above left anything unresolved.


**Details the above leaves out.**

- A prototype belonging to the course being restored has its course id mapped to the new one in the normal Moodle way. One that does not belong to it is given the restored course's scope -- in particular **a site prototype is not restored as a site prototype**, because restoring a course should not create prototypes for the whole site.
- If a restored prototype's name is already taken in that course or at site level it is **renamed**, and the user who ran the restore is notified. Because the questions refer to it by id, they still get exactly the prototype they were written for.
- A **built-in** is the one prototype for which no id mapping can exist, since built-ins are deliberately not carried in a backup (see *Export and import*). It is recognised by its UUID, which is derived from its canonical name and so is identical on every site.
- Restoring a pre-6.0 backup does not create duplicate questions: Moodle recognises questions it already has by a fingerprint of their stored data, and CodeRunner converts a legacy backup to the new storage form before that comparison is made.

**Where the orderings come from**, for anyone checking the above against Moodle: the course task runs before the activity tasks (`restore_plan_builder::build_course_plan()`), and in Moodle 5.x questions live in `mod_qbank` activities, so the course attachment point is restored and mapped before any question is touched. Within one question the plugin structures are attached in the order `qtype`, `qbank`, `local` (`backup_stepslib.php`, the questions step) and dispatched in document order, which is why a question's own data is read before the chain it carries. The final linking pass is launched by `restore_plan::execute_after_restore()` after every task has run.

**Version histories in a backup.** A backup carries each included prototype's whole version history, oldest first, so a restore can rebuild the numbering as it found it. Since each version is a complete record, no diffs need replaying and the change history survives a restore. **In 6.0 an attempt records nothing about prototypes**: pinning attempts to prototype versions is deferred (decision 11), so an attempt resolves against whatever version its prototype currently holds, and there are no recorded version numbers for a restore to rewrite. The carried history is therefore for the author's sake -- viewing, comparing and restoring earlier versions -- and it is also what would make pinning possible in a later release without a change to the backup format.

**Quiz duplication.** Moodle also uses backup and restore to duplicate quizzes. The copy lands in the same course, and its questions keep the ids of the prototypes they use, so nothing changes.

## 10. Migration: every existing question keeps its behaviour

The migration converts both the prototypes and each question’s stored options to the new form, but at run time every question must end up with exactly the same settings as now: template, template parameters, UI parameters and so on. Any difference would be a bug in the migration. The migration will be tested on development sites and then on our own production sites, and released first as an alpha or beta on GitHub for other sites to try, before release through the Moodle plugins directory. Whether the release should also guard against bugs that show up only on sites with unusual data is to be determined. One option is a Moodle environment check that compares every question’s old and new settings before the upgrade and blocks it if any differ (in which case the administrator would need to reinstall the previous 5.x version of CodeRunner to continue the upgrade).

**Questions.** Each question's prototype is found once, by today's name rules, and its id is stored with the question. Its existing option columns are converted mechanically into its overrides JSON. Every non-null inherited column becomes a key; a null one is left out, so that field inherits as it does today. Instance fields such as the sample answer and answer preload simply stay with the question. The other non-inherited columns, such as penalty regime, all-or-nothing grading, answer box size and global extra, hold fields that become inheritable, so each becomes a key whether null or not, with a null stored as an explicit value that matches today's behaviour, usually an empty string. These fields have never been inherited, so storing each question’s own value keeps the question exactly as it is now, unaffected by its prototype or by the Site defaults. Template parameters keep their evaluation language and options at each layer, so Twig- or Python-generated parameters evaluate as before. The old columns are kept until a later release.

**Built-in prototypes** become site-level, read-only prototypes in the manager. As now, each CodeRunner release updates them. Defaults now held in code or in CodeRunner's admin settings move into the Site defaults prototype.

**User-defined prototypes** become prototypes holding all their own fields, inheriting from *Site defaults* as every prototype does, at site scope if they live in the front page's question bank, and otherwise at the scope of the course whose bank contains them (see Scope). Their question text becomes their documentation and their support files move with them. Their test case and answer fields are not carried over; they are normally empty anyway, since a prototype can never be run as a question. A prototype question's own global extra has never had any effect, so it is not carried over; any that are non-empty are listed in the prototype health report (see *Suggested phase 1*), so their authors can move them deliberately. The new test case field switches that determine which test case fields a question displays are all *on* in the Site defaults prototype, and migrated prototypes leave them unset, so the question form shows every test case field, as it does today.

**The old prototype questions** are left in place as ordinary questions, which keeps the migration non-destructive. Nothing resolves to them any more. The migration points each one at the prototype it became, so it simply becomes an unused question of that prototype. Because CodeRunner owns its edit form, opening one shows a banner saying the prototype now lives in the manager, with a link to it, and that edits here affect no other question. Moodle has no read-only questions, so the banner is the safeguard. A clean-up script on the *CodeRunner management* page can delete these legacy questions in a later release, once an administrator is satisfied.

**Questions that are already broken** (no prototype, or more than one) are stored without a prototype and stay broken; the prototype health report lists them with the reason.

**Legacy imports.** Moodle XML files containing prototype questions, including the existing ucquestiontypes exports and old course archives, will always import. Each prototype question is created as a prototype in the manager, at the scope of the course whose bank the file is imported into, or at site scope for the front page's bank, as in the migration, and the other questions in the file are linked to it. An identical prototype already available is used instead of creating a copy; a different one with the same name is created under a new name, as for restore. Questions that name a prototype the file does not define are linked by name, as for any import whose file carries no definition of it.

**Optional tidying tools in the prototype manager** (never run automatically)**.** Many user prototypes are copies of a built-in with a few changes. A *rebase* tool could offer to turn such a prototype into a child of the built-in holding only the differences. Its behaviour is unchanged at the moment of rebasing, but it will follow later changes to the built-in, so this is the author's decision. Likewise a *flatten* tool could remove question overrides that merely repeat the prototype's value.

**Suggested phases**

1. Current 5.x line: add a prototype health report, so sites can find missing, duplicate and ambiguous prototypes before upgrading.
2. Version 6.0: the prototype manager, the migration with its before-and-after check, the new question form, legacy import.
3. Version 6.x: parameter definitions (labelled parameter controls in the question form; until then template parameters are edited as JSON, as now), rebase and flatten tools; possibly moving the CodeRunner management scripts into the manager plugin.
4. Version 7.0: remove the legacy prototype questions and the code that supports prototypes as questions.

The migration is additive: it drops no columns and deletes no questions until phase 4. If a fault in the migration is found after a site has been running 6.0 for a while, a corrected migration can be re-run from the retained data, without restoring a pre-upgrade backup and losing the work done since.

## 11. Implications by user group

| Who | What gets better | What gets worse or must be learned |
| --- | --- | --- |
| Students | Nothing visible; questions behave as before | Nothing, provided migration is clean |
| New question authors | One form with no *Customise* step; inherited values visible and labelled; parameters as documented controls | A new prototype picker; the idea that a prototype can have a parent |
| Experienced question authors | Can change any field without copying a prototype; can set course-wide defaults such as penalty regime once | A very different UI, e.g. familiar fields get moved into collapsed sections. |
| Prototype authors | A real editor, child prototypes, usage report, draft and test before publish, parameter definitions | Prototypes leave the question bank; new permissions; deep chains need discipline |
| Course coordinators | Course-level house style in one place; no breakage when questions or banks are moved or shared; can use another course's prototypes | Must decide which prototypes live at course or site level |
| Moodle administrators | No more missing or duplicate prototypes after restores, moves and bank sharing; a health report | A larger upgrade with a migration step to review; a third plugin to install (after the question type and behaviour). |
| Sites sharing questions with other sites | Every question export carries its prototype chain, so questions are portable with nothing to choose | Recipients acquire the prototypes along with the questions; a CodeRunner 5 recipient needs a prototype export as well |
| Developers of related code | A single API that returns a question's resolved settings | Scripts that read CodeRunner's database tables directly must change |

## 12. Risks

- **Rebuilding what question banks give for free.** Versioning, permissions, backup and restore, course copy, import and export all come with questions today. Each must be rebuilt for prototypes, and a gap in backup and restore would break restored courses.
- **Wider blast radius.** An edit to a base prototype reaches every descendant. Drafts, dependents counts and bulk testing before publish are the mitigation, with the change history for backing a change out, and they must exist in the first release, not later.
- **Cross-course dependencies.** A prototype used by other courses can still be changed by its own course's authors. The usage report, drafts and bulk testing before publishing show and limit the effect, but a course that relies on another course's prototype depends on that course's care. Making a copy is always possible for a course that wants independence.
- **Multiple layers can be confusing.** For example, one layer may override template parameters set by its ancestors. The depth warning and the label on each field showing where its value came from should mitigate this.
- **A long transition.** Sites upgrade Moodle and CodeRunner slowly, so legacy import and the old storage must be supported for several years.
- **Cost.** This is a large change to a mature plugin, and most of the user benefit lands in the form and the prototype editor.

## 13. Open questions

1. Attempts are pinned to the prototype versions current when they started, and pick up later changes only through a regrade. Is that the right default, given the opt-in push to attempts in progress (see Versions)?
2. Which sections of the question form should be open by default for a new author?
3. The first release would let anyone with the existing qtype/coderunner:management capability in a course create and edit that course's prototypes (see Permissions). Is that enough, or do some sites need separate capabilities from the start, for example to let teachers use prototypes while only coordinators create or edit them? Should using another course's prototypes need a capability of its own?

## Sources

- [CodeRunner source, release 5.10.8](https://github.com/trampgeek/moodle-qtype_coderunner): questiontype.php (field lists, inheritance and prototype lookup), question.php (parameter and file merging), db/builtin\_PROTOTYPES.xml (built-in prototypes).
- ucquestiontypes, python3\_scratchpad/template.py (the KNOWN\_PARAMS table) and its prototype export.
