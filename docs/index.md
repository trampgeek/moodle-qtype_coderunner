# CodeRunner

Version: 6.0.1 8 December, 2026. Requires **MOODLE V5.0 or later + PHP >=8.1**. Earlier versions
of Moodle must use CodeRunner V4 or V5 depending on the Moodle version.


Authors: Richard Lobb, University of Canterbury, New Zealand.
         Paul McKeown, University of Canterbury, New Zealand.
         Tim Hunt, The Open University, UK.

NOTE: A few sample quizzes containing example CodeRunner questions
are available at [coderunner.org.nz](http://coderunner.org.nz). There's also
[a forum](http://coderunner.org.nz/mod/forum/view.php?id=51) there, where you
can post CodeRunner questions, such as
requests for help if things go wrong, or are looking for ideas on how to write some
unusual question type.

## Introduction

CodeRunner is a Moodle question type that allows teachers to run a program in
order to grade a student's answer. By far the most common use of CodeRunner is
in programming courses where students are asked to write program code to some
specification and that code is then graded by running it in a series of tests.
CodeRunner questions have also been used in other areas of computer science and
engineering to grade questions in which a program must be used to assess correctness.

Regardless of the behaviour chosen for a quiz, CodeRunner questions always
run in an adaptive mode, in which students can click a Check button to see
if their code passes the tests defined in the question. If not, students can
resubmit, typically for a small penalty. In the typical 'all-or-nothing' mode,
all test cases must pass if the submission is to be awarded any marks.
The mark for a set of questions in a quiz is then determined primarily by
which questions the student is able to solve successfully and then secondarily
by how many submissions the student makes on each question.
However, it is also possible to configure CodeRunner questions so
that the mark is determined by how many of the tests the code successfully passed.

CodeRunner has been in use at the University of Canterbury for over fifteen years
running many millions of student quiz question submissions in Python, C, JavaScript,
PHP, Octave and Matlab. It is used in laboratory work, assignments, tests and
exams in multiple courses. In recent years CodeRunner has spread around the
world and as of December 2026 is installed on around 4500 Moodle sites worldwide
(see [here](https://marketplace.moodle.com/plugins/qtype_coderunner/stats)), with
at least some of its language strings translated into over 20 other languages (see
[here](https://marketplace.moodle.com/plugins/qtype_coderunner/translations])).

CodeRunner jobs run on a separate sandbox server called *Jobe* (for JOBEngine).
For instructions on installing a Jobe server, or using existing commercial Jobe servers, see [Setting up a Jobe server](#setting-up-the-jobe-sandbox-server).

Out of the box, Jobe supports the following languages: 
Python3, C, C++, Java, PHP, Pascal, JavaScript (NodeJS) and Octave.
However, other languages are easily supported without altering the source
code of either CodeRunner or the Jobe server just by scripting
the execution of the new language within a Python-based question
(see [supporting new languages](#supporting-or-implementing-new-languages)).

CodeRunner can safely be used on an institutional Moodle server,
provided that the Jobe sandbox software 
is installed on a separate machine with adequate security and
firewalling. However, if CodeRunner-based quizzes are to be used for
tests and final exams, a separate Moodle server is recommended, both for
load reasons and so that various Moodle communication facilities, like
chat and messaging, can be turned off without impacting other classes.

This version of CodeRunner requires Moodle version 5.0 or later,
but previous releases support Moodle version 3.0 or later. 

CodeRunner is developed
and tested on Linux only, but Windows-based Moodle sites have also used it.

A modern 8-core Moodle server can handle an average quiz question
submission rate of well over 1000 Python quiz questions per minute while maintaining
a response time of less than 3 - 4 seconds, assuming the student code
itself runs in a fraction of a second. We have run CodeRunner-based exams
with nearly 500 students and experienced only light to moderate load factors
on our 8-core Moodle server. The Jobe server, which runs student submissions
(see below), is generally more lightly loaded during such an exam, although
this depends on the language being used and the complexity of the individual
questions. Python3 and C are relatively cheap; C++ and Java are much more
expensive.

Some videos introducing CodeRunner and explaining question authoring
are available in [this youtube channel](https://coderunner.org.nz/mod/url/view.php?id=472).

## CodeRunner Installation

This chapter describes how to install CodeRunner. It assumes the
existence of a working Moodle system, version 4.3 or later.

### Installing CodeRunner

CodeRunner requires three separate plug-ins: the question type itself, the prototype manager
that holds its question types, and the specialised adaptive behaviour. They are in three
different github repositories: `github.com/trampgeek/moodle-qtype_coderunner`,
`github.com/trampgeek/moodle-local_coderunner_manager` and
`github.com/trampgeek/moodle-qbehaviour_adaptive_adapted_for_coderunner`. The question type
declares the other two as dependencies, so Moodle will not install it without them. Install the
plugins using one of the following two methods.

EITHER:

1. Download the zip file of the required branch from the [coderunner github repository](https://github.com/trampgeek/moodle-qtype_coderunner)
unzip it into the directory `moodle/public/question/type` and change the name
of the newly-created directory from `moodle-qtype_coderunner-<branchname>` to just
`coderunner`.
Secondly download the zip file of the required question behaviour
from the [behaviour github repository](https://github.com/trampgeek/moodle-qbehaviour_adaptive_adapted_for_coderunner),
unzip it into the directory `moodle/public/question/behaviour` and change the
newly-created directory name to `adaptive_adapted_for_coderunner`.
Thirdly download the zip file of the required coderunner prototype manager from the [coderunner_manager repository](https://github.com/trampgeek/moodle-local_coderunner_manager) and change the newly-created directory name to `coderunner_manager`.
OR

1. Get the code using git by running the following commands in the
public folder of your Moodle install:

       git clone https://github.com/trampgeek/moodle-qtype_coderunner.git question/type/coderunner
       git clone https://github.com/trampgeek/moodle-qbehaviour_adaptive_adapted_for_coderunner.git question/behaviour/adaptive_adapted_for_coderunner
       git clone https://github.com/trampgeek/moodle-local_coderunner_manager local

Either way you may also need to change the ownership
and access rights to ensure the directories and
their contents are readable by the webserver.

You can then complete the
installation by logging onto the server through the web interface as an
administrator and following the prompts to upgrade the database as appropriate.

In its initial configuration, CodeRunner is set to use a University of
Canterbury [Jobe server](https://github.com/trampgeek/jobe) to run jobs. You are
welcome to use this during initial testing, but it is
not intended for production use. Authentication and authorisation
on that server is
via an API-key and the default API-key given with CodeRunner imposes
a limit of 60 runs per hour per Moodle client. If you decide that CodeRunner is
useful to you, *please* set up your own Jobe sandbox as
described in [Setting up the Jobe sandbox server](#setting-up-the-jobe-sandbox-server) below.

In this new version of coderunner, question types are held by the prototype manager rather than in the question bank, so there are
no special questions to damage by accident, and no way to break a question type by duplicating
it. They are still akin to base classes in a prototypal inheritance system like JavaScript's,
and changing one changes every question built on it, so the manager says what depends on a
prototype before you edit or delete it.

### Upgrading from version 5 of CodeRunner to version 6

Upgrading to CodeRunner version 6 from version 5 is a major operation that creates
prototypes in the new prototype manager for every existing version 5 prototype *question*.
Then every CodeRunner question is changed to reference the new prototype in the prototype
manager. All prototype *questions* become defunct but remain present as hooks into the
prototype manager at least until users have become familiar with the design.

Given that the upgrade makes major changes to the database, you should backup the server
before commencing the upgrade so you can restore it if something breaks.

It is also strongly recommended that before upgrading to CodeRunner version 6 from version 5,
you run the Prototype Health Report, available as a card in the 
CodeRunner Management Dashboard, accessible via the *More...* menu in an up-to-date
CodeRunner 5 release. This will identify any cases of missing or duplicate prototypes and questions that lack prototypes. It also reports on a few other potential issues, such as 
use of deprecated template parameters. All faults in the current state should ideally be fixed before attempting the 
upgrade.

It is also recommended that you run the CodeRunner bulk tester on at least one course and make a list of which questions failed testing. This will give you a useful
benchmark for comparison with the post-upgrade state.

All questions that worked correctly in version 5 should continue to work exactly as before
in version 6, except that the old prototype questions are now defunct -- their 
functionality has been moved into the prototype manager.

After running the upgrade you should again run the Prototype Health Report to confirm that
all is well. If you discover that all questions don't have a valid prototype anymore, you 
should inspect the Moodle server ad-hoc task queue (Site administration > Server > Ad hoc tasks) and look for errors. The most likely explanation is that the task that updates
all prototypes and questions hasn't been run at all - have you got CRON enabled on your server?

Assuming the Prototype Health Report doesn't report any more errors than it did before
the upgrade, you should then run the bulk tester on at least one course to confirm
questions are running correctly.

If you have any major failures, you should record as much data as you can regarding the failure, notify the developers of CodeRunner and restore the original
backups.


### Preliminary testing of the CodeRunner question type

Once you have installed the CodeRunner question type, you should be able to
run CodeRunner questions using the University of Canterbury's Jobe Server
as a sandbox. It is
recommended that you do this before proceeding to install and configure your
own Jobe server.

Using the standard Moodle web interface, either as a Moodle
administrator or as a teacher in a course you have set up, go to the Question
Bank and try creating a new CodeRunner question. A simple Python3 test question
is: "Write a function *sqr(n)* that returns the square of its
parameter *n*.". The introductory quick-start guide in the incomplete
[Question Authoring Guide](https://github.com/trampgeek/moodle-qtype_coderunner/blob/master/authorguide.md)
gives step-by-step instructions for creating such a question. Alternatively
you can just try to create a question using the on-line help in the question
authoring form. Test cases for the question might be:

<table>
<tr><th>Test</th><th>Expected</th></tr>
<tr><td>print(sqr(-7))</td><td>49</td></tr>
<tr><td>print(sqr(5))</td><td>25</td></tr>
<tr><td>print(sqr(-1))</td><td>1</td></tr>
<tr><td>print(sqr(0))</td><td>0</td></tr>
<tr><td>print(sqr(-100))</td><td>10000</td></tr>
</table>

You could check the 'UseAsExample' checkbox on the first two (which results
in the student seeing a simple "For example" table) and perhaps make the last
case a hidden test case. (It is recommended that all questions have at least
one hidden test case to prevent students synthesising code that works just for
the known test cases).

Save your new question, then preview it, entering both correct and
incorrect answers.

If you want a few more CodeRunner questions to play with, try importing the
files
`<MoodleHome>/question/type/coderunner/samples/simpledemoquestions.xml` and/or
`<MoodleHome>/question/type/coderunner/samples/python3demoquizquestions.xml`.
These contains
many of the questions from the two tutorial quizzes on the
[demo site](http://www.coderunner.org.nz).
The questions in `python3demoquizquestions.xml` are built on the University of Canterbury
question types, so import
`<MoodleHome>/question/type/coderunner/samples/uocprototypes.xml` **first**: that file predates
CodeRunner 6 and so does not carry its own question types, and an import whose types are missing
is refused rather than allowed to create broken questions. Files exported by CodeRunner 6 carry
the prototypes they need, so this applies only to older exports like these.

Also included in the *samples* folder is a prototype definition,
`prototype\_c\_via\_python.xml`
 that defines a new question type, equivalent to the built-in *c\_program*
type, by scripting in Python the process of compiling and running the student
code. This is a useful template for authors who wish to implement their own
question types or who need to support non-built-in languages. It is discussed
in detail in the section
[Supporting or implementing new languages](#supporting-or-implementing-new-languages).

### Setting up the Jobe sandbox server

Although CodeRunner has a flexible architecture that supports various different
ways of running student task in a protected ("sandboxed") environment, only
one sandbox - the Jobe sandbox - is supported by the current version. This
sandbox makes use of a
separate server, developed specifically for use by CodeRunner, called *Jobe*.

CodeRunner is initially configured to use a small, outward-facing Jobe server
at the University of Canterbury, and this server can
be used for initial testing. However, the Canterbury server is not suitable
for production use; institutions will need to install and operate their own Jobe server
when using CodeRunner in a production capacity.

Instructions for installing a Jobe server are provided in the Jobe documentation.
Once Jobe is installed, use the Moodle administrator interface for the
CodeRunner plug-in to specify the Jobe host name and port number. Multiple 
semicolon-separated Jobe servers can also be specified for increased bandwidth;
one is selected at random for each run.

There are three different ways to set up access to a Jobe server.

1. Use a commercial service. A web search for an on-line Jobe server should find at least one or two commercial services that you can use for running all your CodeRunner tasks. These may give you free runs for low to moderate usage. 

2. Use a *jobeinabox* Podman or Docker server. The Dockerfile for this is available [here](https://github.com/trampgeek/jobeinabox) or you can directly load a prebuilt image from [trampgeek/jobeinabox](https://hub.docker.com/r/trampgeek/jobeinabox).

3. For maximum flexibility you can build your own Jobe server by following the instructions at
[https://github.com/trampgeek/jobe](https://github.com/trampgeek/jobe). A video walkthrough of the process of setting up a Jobe server
on a DigitalOcean droplet, and connecting an existing CodeRunner plugin to it, is
available [here](https://www.youtube.com/watch?v=dGpnQpLnERw). The Digital Ocean UIs have changed since this
was recorded, but the basic process is unchanged.

Whichever option you choose, you will need to use the
Moodle administrator interface for the CodeRunner plug-in to specify the Jobe
host name and perhaps port number. Depending on how you've chosen to
configure your Jobe server, you may also need to supply an API-Key through
the same interface.

Jobe comes with a test script [testsubmit.py](https://github.com/trampgeek/jobe/blob/master/testsubmit.py) that exercises all the built-in Jobe languages.

Please be aware that
unless the Moodle server is itself carefully firewalled, Jobe tasks are likely
to be able to open connections to other machines within your intranet or
elsewhere.

### Setting the quiz review options

It is important that students get shown the result table when they click *Check*.
In Moodle quiz question parlance, the result table is called the question's *Specific
feedback* and the quiz review options normally control when that feedback should
be displayed to the student. By default, however, CodeRunner always displays this
result table; if you wish to have the quiz review options control when it is
shown you must change the *Feedback* drop-down in the question author form from
its default *Force show* to *Set by quiz*.

Some recommended setting in the "During the attempt" column of the quiz review
options are:

 1. Right answer. This should be unchecked, at least in the "During the attempt"
    column and possibly elsewhere, if you don't want your sample answers leaked
    to the whole class.

 1. Whether correct. This should probably be unchecked if the quiz includes
    any non-coderunner questions. It doesn't appear to affect CodeRunner
    feedback but if left checked will result in other questions types
    displaying an excessive amount of help when *Check* is clicked.

 1.  Marks and General feedback. These should probably be checked.


### Running the test suites

Moodle supports two different test environments: *phpunit* for unit testing of PHP modules
and *behat* for acceptance testing (which drives Moodle through a virtual browser). CodeRunner
has extensive test suites of both sorts, so if your Moodle installation includes test environments
you might wish to test the CodeRunner installation.

Tests that run code need a reachable Jobe server, named in a configuration file that
you have to create. Copy

    <moodlehome>/public/question/type/coderunner/tests/fixtures/test-sandbox-config-dist.php

to `test-sandbox-config.php` beside it, and edit it to name your Jobe host. Tests needing a
sandbox *skip* rather than fail when that file is absent or the server cannot be reached, so a
run with no Jobe server reports a few dozen skipped tests and no failures.

#### Running PHPUnit

Initialise the phpunit environment, then run the test suites for both the qtype\_coderunner
and the local\_coderunner\_manager plugins.

    cd <moodlehome>
    sudo php public/admin/tool/phpunit/cli/init.php
    sudo -u www-data vendor/bin/phpunit --testsuite="qtype_coderunner_testsuite"
    sudo -u www-data vendor/bin/phpunit --testsuite="local_coderunner_manager_testsuite"

If you're on a Red Hat or similar system in which the web server runs as
*apache*, you should replace *www-data* with *apache*.

Two things to know before reading the output. **A failure that names a sandbox or a language you
have not installed can be ignored**; the test name says which. And **the environment has to be
re-initialised whenever a plugin's version number changes**, which includes every CodeRunner
upgrade: phpunit otherwise refuses to run at all, printing a few lines and exiting, which is
easily mistaken for a pass.

#### Running Behat

Only CodeRunner has behat tests, because the prototype manager is just a support library for the
qtype plugin, which fully exercises the prototype manager anyway.

Initialise the behat environment and run tests as follows:

    cd <moodlehome>
    php public/admin/tool/behat/cli/init.php       # once; several minutes

    # Behat needs a webdriver. The simplest is chromedriver matching your Chrome:
    chromedriver --port=4444 --url-base=/wd/hub &

    vendor/bin/behat --config <behat_dataroot>/behatrun/behat/behat.yml \
        --tags=qtype_coderunner


Feel free to [email the principal developer](mailto:richard.lobb@canterbury.ac.nz) if you have problems
with the installation.

## Uninstalling CodeRunner

Uninstalling CodeRunner isn't possible if you have site users who have attempted quizzes
that used CodeRunner questions, as their attempts recorded in the database
would be left referencing a nonexisting plugin. However
if you have installed CodeRunner for brief testing and no longer wish to use it, you should be
also to uninstall it as follows (although restoring to a backup prior to the install is likely
to be much easier).

To uninstall CodeRunner you need to uninstall the three plugins you installed initially.
All three can be uninstalled by a system administrator
using the *Uninstall*
link in the Moodle *Manage plugins* page. BUT in order for that link to be
present for the question type and prototype manager plugins you will first need
to delete *all* CodeRunner questions and prototypes respectively. This can be
a slow process.

You need to do the following:

 1. Backup your server.

 2. Find any quizzes that use CodeRunner questions and either delete them or
    remove the CodeRunner questions from them. If you don't do this, then when
    you try to delete the questions from the question bank (step 3) they will simply be
    hidden rather than properly deleted.

 3. Delete all the CodeRunner questions in all courses.

 4. You should then find the Uninstall link showing for CodeRunner in the Manage plugins page.
    If not, you must still have some CodeRunner questions hidden away somewhere. If you
    have CLI admin rights, you should be able to find them with the SQL command:

        select id, category, name from mdl_question where qtype='coderunner';

    Alternatively, use the
    CodeRunner question bank browser, accessible via the CodeRunner Management page, for
    each course that might contain CodeRunner questions.

 5. Using the prototype manager, delete all question prototypes from all courses, including
    the site prototypes and built-in prototypes.

 6. You should now be able to uninstall the prototype manager (*local_coderunner_manager*) via
    the site administrator's manage plugins page.
    It needs to be uninstalled after the question type rather than before, as
    the question type declares it as a
    dependency.

  6. Lastly, remove the qbehaviour_adaptive_adapted_for_coderunner plugin. 


## The Architecture of CodeRunner

Although it's straightforward to write simple questions using the
built-in question types, anything more advanced than that requires
an understanding of how CodeRunner works.

### An introduction to CodeRunner question types

In its initial out-of-the-box configuration, CodeRunner supports a number of
different question types, such as *python3*, *java_class*, *java_program* etc. Each question
type defines a large number of parameters (*settings*) such as the programming language, execution parameters,
user interface, and time and memory limits. One particularly important setting is the 
*template* that defines how the executable program should be
assembled from the student submission and the author's tests.

The set of all parameters
for executing a question of some particular type, excluding its specific attributes like the question's 
specification and test cases, is defined by its *prototype*, which is essentially just another name
for a CodeRunner question type.

The set of all prototypes is managed by a support plugin called the *prototype manager*.
Question authors can access this directly and define their own prototypes, allowing almost arbitrarily
complex question types to be defined. The author can even design their own user interfaces in
JavaScript. Custom question types are built on top of existing question types
in a multilayered form called a *prototype chain*. 

Question prototypes are explained in more detail in the section [Question types](#question-types-in-more-detail).

<img src="images/2-coderunnersettings.png" width="620" height="372"
alt="The CodeRunner plugin merges a question's prototype chain and overrides to get its settings" />

### Grading a question

The block diagram below shows a simplified version of the flow of data
as a student submission is graded. It assumes the question's settings have all been obtained from
its question type (the question's "prototype") -- that process (settings *resolution*) happens only
once, when the question is first loaded. For the purposes of this discussion the most
important setting is the template -- a [Twig](http://twig.sensiolabs.org/) document.

<img src="images/2-coderunnerarchitecture.png" width="473" height="250" />

Following through the grading process step by step:

1. For each of the test cases, the [Twig template engine](http://twig.sensiolabs.org/)
merges the student's submitted answer with
the question's template together with code for this particular test case to yield an executable program.
By "executable", we mean a program that can be executed, possibly
with a preliminary compilation step.
1. The executable program is passed to the Jobe sandbox, which compiles
   the program (if necessary) and runs it,
   using the standard input supplied by the testcase.
1. The output from the run is passed into whatever Grader component is
   configured, as is the expected output specified for the test case.
   The most common grader is the
   "exact match" grader but other types are available.
1. The output from the grader is a "test result object" which contains
   (amongst other things) "Expected" and "Got" attributes.
1. Every step from the Twig expansion onwards is repeated for all testcases, giving an
   array of test result objects (not shown explicitly in the figure).
1. All the test results are passed to the CodeRunner question renderer,
   which presents them to the user as the Results Table. Tests that pass
   are shown with a green tick and failing ones shown with a red cross.
   Typically the whole table is coloured red if any tests fail or green
   if all tests pass.

The above description is somewhat simplified, in the following ways:

 *  It is not always necessary to
    run a different job in the sandbox for each test case. Instead, all tests can often
    be combined into a single executable program. This is achieved by use of what is known as
    a "combinator template" rather than the simpler "per-test template" described
    above. Combinator templates are useful with questions of the *write-a-function*
    or *write-a-class* variety. They are not often used with *write-a-program* questions,
    which are usually tested with different standard inputs, so multiple
    execution runs are required. Furthermore, even with write-a-function questions
    that do have a combinator template,
    CodeRunner will fall back to running tests one-at-a-time (still using the combinator
    template) if running all tests in the one program gives some form of runtime error,
    in order that students can be
    presented with all test results up until the one that failed.

    Combinator templates are explained in the [Templates](#templates)
    section.

 *  The question author can pass parameters to the
    Twig template engine when it merges the question's template with the student answer
    and the test cases. Such parameters add considerable flexibility to question
    types, allow question authors to selectively enable features such
    as style checkers and allowed/disallowed constructs. This functionality
    is discussed in the [Template parameters](#template-parameters) section.

 *  The above description ignores *template graders*, where the question's
    template includes code to do grading as well as testing. Template
    graders support more advanced testing
    strategies, such as running thousands of tests or awarding marks in more complex
    ways than is possible with the standard option of either "all-or-nothing" marking
    or linear summation of individual test marks.

    A per-test-case template grader can be used to define each
    row of the result table, or a combinator template grader can be used to
    defines the entire feedback panel, with or without a result table.
    See the section on [Grading with templates](#grading-with-templates) for
    more information.

## Question types in more detail

CodeRunner comes with question types for the common languages and ways of asking — write a
function, write a program, write a class — and you can build your own on top of them whenever the
built-in set does provide the functionality you want.

A question type is called a **prototype**, and it provides the question settings, such as the
language and sandbox to run in, the limits to run under, the grader to mark with, and the template
that says how a runnable program is built from the student's answer and the question's test cases.
Each question specifies which prototype it is built on, and adds to the prototype the specification
of the problem and the test cases to be used. The question can also override any subset of the settings inherited
from the prototype. 

In CodeRunner version 6, a prototype is **not** represented as a (pseudo) question, 
which is the main thing to unlearn if you are coming from
CodeRunner 5. Prototypes live in the prototype manager, a companion plugin that CodeRunner
installs alongside itself, rather than in a question bank. This is a much more robust system:
there are no special questions to
damage by accident, and no way to break a question type by renaming, duplicating or moving a question. A
prototype may itself be built on another prototype, so a question's settings are resolved along a
*chain* that ends at a single site-wide prototype called *Site defaults*.

The rest of this chapter is about using the built-in types; [Creating your own question
types](#creating-your-own-question-types) is about making new ones.


### Test cases

Test cases are defined by the question author to check the student's code.
Each test case defines a fragment of test code, the standard input to be used
when the test program is run and the expected output from that run. There is also
an *Extra* field into which the question author can put hidden test-case specific code, although
they must modify the question's template to include this either before or after the visible
test code. 

The test program is constructed from the test case information plus the
student's submission using the template defined by the prototype. The template
can be either a *per-test template*, which defines a different program for
each test case or a *combinator template*, which has the ability to define a program that combines
multiple test cases into a single run. Templates are explained in the [Templates](#templates)
section.

### Support files

The author can also add additional files to the execution environment. These might be data files
used by the test cases or library code that is executed while testing. With complex question types, it
is often easier to package up the test environment into multiple support files which the template simply 
imports and executes rather than trying to pack all the environment into the template itself.

### Graders

A question type says how the correctness of a submission is judged, by naming one of four
graders: an *EqualityGrader*, a *NearEqualityGrader*, a *RegexGrader* or a *TemplateGrader*.

 * The EqualityGrader expects
the output from the test execution to exactly match the expected output
for the testcase.
 * The NearEqualityGrader is similar but is case insensitive
and tolerates variations in the amount of white space (e.g. missing or extra
blank lines, or multiple spaces where only one was expected).
 * The RegexGrader takes the *Expected* output as a regular expression (which
should not have PERL-type delimiters) and tries to find a match anywhere within
the output. Thus for example an expected value of 'ab.*z' would match any output that contains the
characters 'ab' anywhere in the output and a 'z' character somewhere later.
To force matching of the entire output, start and end the regular expression
with '\A' and '\Z' respectively. Regular expression matching uses MULTILINE
and DOTALL options.
 * Template graders are more complicated but give the question author almost
unlimited flexibility in controlling the execution, grading and result
display; see the section [Grading with templates](#grading-with-templates).

The EqualityGrader is recommended for most normal use, as it
encourages students to get their output exactly correct. CodeRunner allows question authors
to specify a penalty regime to be applied to submissions, such as 0, 10, 20, ... . 
The initial penalty (zero in this case) should be small so that students can correct trivial
errors in their submissions at little or no cost. This is generally a
better approach than trying to award part marks for not-quite-right answers.

Although very powerful, regular expression graders are 
likely to confuse students who are unfamiliar with regular expressions, as
the expected regular expression is shown to them in the result table. It is usually
better to use hidden test code in the test's *Extra* field or to use a template grader.


### Choosing the question type

The first section of the question authoring form is headed **CodeRunner question type**, and
choosing from it is the first thing to do when writing a question: much of what follows below it
in the authoring form depends
on the type you choose, so the rest of the form is redrawn each time the question type is changed.

The menu is labelled *Question type* and its entries are grouped by where the type comes from —
**This course** first, then **Site** — with each course's types indented under the type they were
built on, to make the inheritance chain apparent. 

<img src="images/coderunner type selection.png" width="620" height="372"
alt="Choosing a course and a CodeRunner question type" />

If the question author has access to more than one course, and if any of the other courses have
custom prototypes, the question-type selector is presented as a  **A *From ... use ...* pair**.
The first menu chooses a course, the second the type within it, so you can build a question on another
course's question type as readily as on your own. Which courses you are offered is not a
sharing setting that somebody has to switch on: you are offered a course if you may manage
CodeRunner questions in it, and every author is offered the site library. See
[Sharing a question type between courses](#sharing-a-question-type-between-courses), which has
a warning worth reading before you rely on it.

When a particular question type is selected, the following additional information appears:

 * **The chain**, in small grey type beside the menu, e.g. `Site defaults › python3 ›
   python3_scratchpad`. It reads left to right from the most general to the type you chose, and it
   is the order in which the question's settings are resolved.
 * **A brief summary of the question type**.
 * **The *Question type details* panel**, initially collapsed. This panel holds the documentation the type's
   author wrote, and is the manual for the type you are about to use.

**Changing either menu reloads the page.** This is deliberate rather than an accident of the
form: the server works out afresh which settings the question inherits, what their values now
are, which notes say where each came from, and even which editor the student answer box uses.
Nothing you have typed is lost in the reload, and nothing is saved or validated by it either —
the form comes back exactly as you left it, with the new type's values in the fields you have not
overridden.

Changing the type of a question that already exists is allowed and is the same mechanism: every
field you have not overridden takes its value from the new type. To move *many* questions onto
another type at once, do not edit them one by one — see
[Moving questions to another question type](#moving-questions-to-another-question-type).

### Prototypes and inheritance

Every CodeRunner question is built on a prototype — the question type chosen in the section
described above. Everything else on the form is a *setting*, and every setting has an **Inherit**
checkbox:

 * Ticked, the question takes the value from its prototype — or from that prototype's parent, and
   so on up the chain — and the note beside the field says where it comes from, for example
   *Inherited from python3_scratchpad*. If any prototype in the chain publishes a changed value,
   the question will be updated to track that change *the next time the question is loaded*.
   Settings that can be seen in the displayed question (e.g.
   penalty regime) will be immediately visible to students when the page is refreshed. Those that affect
   execution (e.g. language, time limit) will take effect on the next run (Check/Precheck). Note that
   this differs from how changes to the question's own fields (specification, test cases etc) are
   handled: Moodle creates a new question version during editing and the new version does not
   take effect until a new question *attempt* is begin.
 * Unticked, the question holds its own value and stops following the chain for that one field.

The key fact here is that a question overrides the fields it needs and no
others, so a prototype is the place to fix a setting for every question built on it.

**Template parameters are merged rather than replaced.** A question's template parameters are
combined with those of its prototype and its ancestors, so a question can set one parameter
without restating the rest.

The same applies to [*UI parameters*](#ui-parameters).

**Prototypes may be built on prototypes.** A chain can be as deep as you find useful, and it
always ends at *Site defaults*, a single site-wide prototype holding the values that apply when
nothing else sets them. A site administrator can edit *Site defaults*; it cannot be deleted.

A question whose prototype cannot be found reports *Missing or broken prototype* when attempted,
and says so in the editor. That is rare in CodeRunner 6, since a question refers to its prototype
directly rather than by name, but it can happen in some broken import or backup-restore 
scenarios. The editor explains both ways out: install or create a
question type of the name the question is asking for, which repairs every question waiting for
it, or choose the type the question should use and save.

### An example question type

The C-function question type expects students to submit a C function, plus possible
additional support functions, to some specification. As a trivial example, the question
might ask "Write a C function with signature `int sqr(int n)` that returns
the square of its parameter *n*". The author will then provide some test
cases, such as

    printf("%d\n", sqr(-11));

and give the expected output from this test.

A per-test template for such a question type would then wrap the
submission and
the test code into a single program like:

    #include <stdio.h>

    // --- Student's answer is inserted here ----

    int main()
    {
        printf("%d\n", sqr(-11));
        return 0;
    }

which would be compiled and run for each test case. The output from the run would
then be compared with
the specified expected output (121) and the test case would be marked right
or wrong accordingly.

That example assumes the use of a per-test template rather than the more complicated
combinator template that is actually used by the built-in C function question type.
See the section
on [Templates](#templates) for more details.

### Built-in question types

The file `<moodlehome>/public/question/type/coderunner/db/builtin_PROTOTYPES.xml`
holds the definitions of all the built-in question types. The initial CodeRunner install process, and every
later upgrade, loads them into the prototype manager at *Site* scope, where they are available
to every course on the site.

A built-in is read-only in a course's prototype list. It can be edited only by
a site administrator, via the site home page. Unlike in version 5, an edit is not lost at the next
upgrade for the following reasons.

 The first change to a built-in *splits* it:

 * The built-in prototype you edited keeps its name, its history, its child prototypes and every
   question built on it, but is no longer marked as built-in.
 * The original built-in version is copied into a new prototype named the same as the original
   but with the string
   *(stock)* appended, e.g. `python3 (stock)`. This copy is now the prototype tagged as *built in*.
 * The prototype you edited is re-parented to inherit from that stock copy.

Later CodeRunner releases go on updating the stock copy, and because your copy has that as its parent, 
your changes continue to apply on top of it.
The questions that were descendents of the original are descendents of your edited prototype which
in turn inherits from the original -- they inherit all your changes and don't need to be edited or moved. 

Importing a prototype over a built-in splits it the same way.

Once a built-in has been split, the stock copy cannot be split a second time. To make further changes,
edit the one still holding the original name (i.e. without '(stock)' appended).

If you would rather leave the built-in untouched, make a prototype of your own that
**inherits** from it: set only the fields you want different, and everything else goes on
following the built-in, including the improvements each release brings (unless overridden by your
edited version). Creating prototypes is
covered in [Creating your own question types](#creating-your-own-question-types).

Built-in question types include the following:

 1. **c\_function**. This is the question type discussed in the above
    example, except that it uses a combinator template. The student supplies
    just a function (plus possible support functions) and each test is (typically) of the form

        printf(format_string, func(arg1, arg2, ..))

    The template for this question type generates some standard includes, followed
    by the student code followed by a main function that executes the tests one by
    one. However, if any of the test cases have any standard input defined, the
    template is expanded and executed separately for each test case separately.

    The manner in which a C (or any other) program is executed is primarily
    defined by the Jobe sandbox that runs the code. By default it
    uses the `gcc` compiler with the language set to
    accept C99 and with both *-Wall* and *-Werror* options set on the command line
    to issue all warnings and reject the code if there are any warnings. If you
    want different compile-and-run behaviour, you can either:
 
    * In the question, untick *Inherit* beside the *Sandbox parameters* field and set
        custom values for _compileargs_, _linkargs_ and _runargs_, as explained in the
        in-line help in the authoring form, or

    * Get a site administrator to edit the built-in, as explained above, or

    * Define your own question type as explained in the section
        [Supporting or implementing new languages](#supporting-or-implementing-new-languages).

    The first option changes just one question. The second changes *all* C function questions. The
    third changes every question built on the new type.


 1. **cpp\_function**. This is the C++ version of the previous question type.
    The student supplies just a function (plus possible support functions)
    and each test is (typically) of the form

        cout << func(arg1, arg2, ..)

    The template for this question type generates some standard includes, followed
    by the line

        using namespace std;

    followed by the student code followed by a main function that executes the tests one by
    one.

1. **c\_program** and **cpp\_program**. These two very simple question types
    require the student to supply
    a complete working program. For each test case the author usually provides
    `stdin` and specifies the expected `stdout`. The program is compiled and run
    as-is, and in the default all-or-nothing grading mode, must produce the right
    output for all test cases to be marked correct.

 1. **python3**. Used for most Python3 questions. For each test case, the student
    code is run first, followed by the test code.

 1. **python3\_w\_input**. A variant of the *python3* question in which the
    `input` function is redefined at the start of the program so that the standard
    input characters that it consumes are echoed to standard output as they are
    when typed on the keyboard during interactive testing. A slight downside of
    this question type compared to the *python3* type is that the student code
    is displaced downwards in the file so that line numbers present in any
    syntax or runtime error messages do not match those in the student's original
    code.

 1. **java\_method**. This is intended for early Java teaching where students are
    still learning to write individual methods. The student code is a single method,
    plus possible support methods, that is wrapped in a class together with a
    static main method containing the supplied tests (which will generally call the
    student's method and print the results).

 1. **java\_class**. Here the student writes an entire class (or possibly
    multiple classes in a single file). The test cases are then wrapped in the main
    method for a separate
    public test class which is added to the students class and the whole is then
    executed. The class the student writes may be either private or public; the
    template replaces any occurrences of `public class` in the submission with
    just `class`. While students might construct programs
    that will not be correctly processed by this simplistic substitution, the
    outcome will simply be that they fail the tests. They will soon learn to write
    their
    classes in the expected manner (i.e. with `public` and `class` on the same
    line, separated by a single space)!

 1. **java\_program**. Here the student writes a complete program which is compiled
    then executed once for each test case to see if it generates the expected output
    for that test. The name of the main class, which is needed for naming the
    source file, is extracted from the submission by a regular expression search for
    a public class with a `public static void main` method.

 1. **octave\_function**. This uses the open-source Octave system to process
    matlab-like student submissions.

 1. **php**. A php question in which the student submission is a normal php
    file, with PHP code enclosed in <?php ... ?> tags and the output is the
    usual PHP output including all HTML content outside the php tags.

Other less commonly used built-in question types are:
*nodejs*, *pascal\_program* and *pascal\_function*.

This base set is a starting point rather than a fixed menu: see
[Creating your own question types](#creating-your-own-question-types) for how to build your own on
top of them.

### Some more-specialised question types

The following question types, used by the University
of Canterbury (UOC) are not part of the basic supported question type set.
They can be imported, if desired, from the file
`uocprototypes.xml`, located in the
[samples folder](https://github.com/trampgeek/moodle-qtype_coderunner/tree/master/samples) in CodeRunner
repo. 
However, they were written many years ago and
come with no guarantees of correctness or on-going support. More up-to-date
variants of these question types might be available in
[this GitHub repo](https://github.com/trampgeek/ucquestiontypes), though
again with no guarantees or support.

The UOC question types include:

 1. **python3\_cosc121**. This is a complex Python3 question
type that was used at the University of Canterbury for nearly all questions in
the COSC121 course some years ago.  The student submission
is first passed through the [pylint](https://www.pylint.org/)
source code analyser and the submission is rejected if pylint gives any errors.
Otherwise testing proceeds as normal. Obviously, *pylint* needs to be installed
on the sandbox server. This question type takes many different template
parameters (see the section entitled *Template parameters* for an explanation
of what these are) to allow it to be used for a wide range of different problems.
For example, it can be configured to require or disallow specific language
constructs (e.g. when requiring students to rewrite a *for* loop as a *while*
loop), or to limit function size to a given value, or to strip the *main*
function from the student's code so that the support functions can be tested
in isolation. Details on how to use this question type, or any other, can
be found by expanding the *Question Type Details* section in the question
editing page.

 1. **matlab\_function**. Used for Matlab function questions. Student code must be a
function declaration, which is tested with each testcase. The name is actually
a lie, as this question type now uses Octave instead, which is much more
efficient and easier for the question author to program within the CodeRunner
context. However, Octave has many subtle differences
from Matlab and some problems are inevitable. Caveat emptor.

 1. **matlab\_script**. Like matlab\_function, this is a lie as it actually
uses Octave. It runs the test code first (which usually sets up a context)
and then runs the student's code, which may or may not generate output
dependent on the context. Finally the code in Extra Template Data is run
(if any). Octave's `disp` function is replaced with one that emulates
Matlab's more closely, but, as above: caveat emptor.


## Templates

Templates are the key to understanding how a submission is tested. Every question
has a template, inherited from its question type or set in the question itself,
which defines how the executable program is constructed from the student's
answer, the test code and other custom code within the template itself.

The template for a question is by default inherited from the question's prototype, which is
where the question type is defined. The authoring form shows it like any other setting: the
inherited template is there to read, and untick *Inherit* beside it to give this question a
template of its own.

A question's template can be either a *per-test template* or a *combinator
template*. The first one is the simpler; it is applied once for every test
in the question to yield an executable program which is sent to the sandbox.
Each such execution defines one row of the result table. Combinator templates,
as the name implies, are able to combine multiple test cases into a single
execution, provided there is no standard input for any of the test cases. We
will discuss the simpler per-test template first.

### Per-test templates

A *per\_test\_template* is essentially a program with "placeholders" into which
are inserted the student's answer and the test code for the test case being run.
The expanded template is then sent to the sandbox where it is compiled (if necessary)
and run with the standard input defined in the testcase. The output returned
from the sandbox is then matched against the expected output for the testcase,
where a 'match' is defined by the chosen grader: an exact match,
a nearly exact match or a regular-expression match. There is also the possibility
to perform grading within the template itself, using a 'template grader';
this possibility is discussed later, in the section
[Grading with templates](#grading-with-templates).

Expansion of the template is done by the
[Twig](https://twig.symfony.com/) template engine. The engine is given both
the template to be rendered and a set of pre-defined variables that we will
call the *Twig Context*. The default set of context variables is:

 * STUDENT\_ANSWER, which, with the simplest user-interface (UI) plugins, is just the text the student entered into the answer box. With more complex UIs, it is a JSON record containing the UI's serialised state,
 * TEST, which is a record containing the testcase. See [The Twig TEST variable](#the-twig-test-variable).
 * IS\_PRECHECK, which has the value 1 (True) if the template is being evaluated as
a result of a student clicking the *Precheck* button or 0 (False) otherwise.
 * ANSWER\_LANGUAGE, which is meaningful only for multilanguage questions, for
which it contains the language chosen by the student from a drop-down list. See
[Multilanguage questions](#multilanguage-questions).
 * ATTACHMENTS, which is a comma-separated list of the names of any files that
the student has attached to their submission.
 * STUDENT, which is a record describing the current student. See [The Twig STUDENT variable](#the-twig-student-variable).
 * QUESTION, which is the Moodle `Question` object itself. See [The Twig QUESTION variable](#the-twig-question-variable).
 * QUIZ, which is a record containing the name of the quiz in which the question is being
   attempted and an array of the quiz's tags. See [The Twig QUIZ variable](#the-twig-quiz-variable).

Additionally, if the question author has set any template parameters and has
checked the *Hoist template parameters* checkbox, the context will include
all the values defined by the template parameters field. This will be explained
in the section [Template parameters](#template-parameters).

The TEST attributes most likely to be used within
the template are TEST.testcode (the code to execute for the test)
and TEST.extra (the extra test data provided in the
question authoring form). The template will typically use just the TEST.testcode
field, which is the "test" field of the testcase. It is usually
a bit of code to be run to test the student's answer.

When Twig processes the template, it replaces any occurrences of
strings of the form `{{ TWIG_VARIABLE }}` with the value of the given
TWIG_VARIABLE (e.g. STUDENT\_ANSWER). As an example,
the question type *c\_function*, which asks students to write a C function,
might have the following template (if it used a per-test template):

    #include <stdio.h>
    #include <stdlib.h>
    #include <ctype.h>

    {{ STUDENT_ANSWER }}

    int main() {
        {{ TEST.testcode }};
        return 0;
    }

A typical test (i.e. `TEST.testcode`) for a question asking students to write a
function that
returns the square of its parameter might be:

    printf("%d\n", sqr(-9))

with the expected output of 81. The result of substituting both the student
code and the test code into the template might then be the following program
(depending on the student's answer, of course):

    #include <stdio.h>
    #include <stdlib.h>
    #include <ctype.h>

    int sqr(int n) {
        return n * n;
    }

    int main() {
        printf("%d\n", sqr(-9));
        return 0;
    }

When authoring a question you can read the template for your chosen question type 
by expanding the *Template and result table* section and inspecting the
*Template* field. To edit it, uncheck the *Inherit* checkbox. Additionally,
if you check the *Template debugging* checkbox you will get to see
in the output web page each of the
complete programs that gets run during a question submission. This is for
development only and should not be used in a production question.

### Combinator templates

Beside the template, in the authoring form's *Template and result table* section, is a
checkbox labelled *Is combinator*. If it is checked the template is a *combinator template*.
Such templates
receive the same Twig Context as per-test templates except that rather than a TEST
variable they are given a TESTCASES variable, which is a list of all the individual TEST
objects. A combinator template is expected
to iterate through all the tests in a single run, separating the output
from the different tests with a special separator string, defined within the
question authoring form. The default separator string is

    "#<ab@17943918#@>#"

on a line by itself.

The template used by the built-in C function question type is not actually
a per-test template as suggested above, but is the following combinator template.

    #include <stdio.h>
    #include <stdlib.h>
    #include <ctype.h>
    #include <string.h>
    #include <stdbool.h>
    #include <math.h>
    #define SEPARATOR "#<ab@17943918#@>#"

    {{ STUDENT_ANSWER }}

    int main() {
    {% for TEST in TESTCASES %}
       {
        {{ TEST.testcode }};
       }
        {% if not loop.last %}printf("%s\n", SEPARATOR);{% endif %}
    {% endfor %}
        return 0;
    }

The Twig template language control structures are wrapped in `{%`
and `%}`. If a C-function question had two three test cases, the above template
might expand to something like the following. Note that the separate tests
are enclosed in braces to provide
a local syntactic context.

    #include <stdio.h>
    #include <stdlib.h>
    #include <ctype.h>
    #include <string.h>
    #include <stdbool.h>
    #include <math.h>
    #define SEPARATOR "#<ab@17943918#@>#"

    int sqr(int n) {
        return n * n;
    }

    int main() {
        {
         printf("%d\n", sqr(-9));
         printf("%s\n", SEPARATOR);
        }
        {
         printf("%d\n", sqr(11));
         printf("%s\n", SEPARATOR);
        }
        {
         printf("%d\n", sqr(-13));
         return 0;
        }
    }

The output from the execution is then the outputs from the three tests
separated by a special separator string. 

On receiving the output back from the sandbox, CodeRunner
then splits the output using the separator into three separate test outputs,
exactly as if a per-test template had been used on each test case separately.

The use of a combinator template is problematic with questions that require standard input:
if each test has its own standard input, and all tests are combined into a
single program, what is the standard input for that program? By default
if a question has standard inputs defined for any of the tests but has a
combinator template defined, CodeRunner simply runs each test
separately on the sandbox. It does that by using the combinator template but feeding it
a singleton list of testcases on each run, i.e. the list [test[0]] on the first
run, [test[1]] on the second and so on. In each case, the standard input is
set to be a file containing the contents of the *Standard Input* field of
the particular testcase being run.
The combinator template is then
functioning just like a per-test template but using the TESTCASES variable
rather than a TEST variable.

However, advanced combinator templates can sometimes manage the multiple
runs themselves, e.g. using Python subprocesses. To enable this, there
is a checkbox "Allow multiple stdins" which, if checked, reverts to the usual
combinator mode of passing all testcases to the combinator template in a
single run.

The use of a combinator also becomes problematic if the student's code causes
a premature abort due
to a run error, such as a segmentation fault or a CPU time limit exceeded. In
such cases, CodeRunner reruns the tests, using the combinator template in
a per-test mode, as described above.

### Overriding the template in one question

As mentioned above, a question inherits its template from its prototype, and unticking *Inherit*
beside the *Template* field lets the author edit it for that question alone. The rest of the
question's settings go on inheriting as before.

As a simple example, consider the following question:

"What is the missing line in the *sqr* function shown below, which returns
the square of its parameter *n*? Enter only the missing line as your answer."

    int sqr(int n) {
        // What code replaces this line?
    }

Suppose further that you wished the test column of the result table to display
just, say, `sqr(-11)` rather than `printf("%d, sqr(-11));`

You could set such a question using a template like:

    #include <stdio.h>
    #include <stdlib.h>
    #include <ctype.h>

    int sqr(int n) {
       {{ STUDENT_ANSWER }}
    }

    int main() {
        printf("%d\n", {{ TEST.testcode }});
        return 0;
    }

The authoring interface
allows the author to set the size of the student's answer box, and in a
case like the above you'd typically set it to just one or two lines in height
and perhaps 30 columns in width.

The above example was chosen to illustrate how template editing works, but it's
not a very compelling practical example. It would generally be easier for
the author and less confusing for the student if the question were posed as
a standard built-in write-a-function question, but using the *Preload* capability
in the question authoring form to pre-load the student answer box with something
like

    // A function to return the square of its parameter n
    int sqr(int n) {
        // *** Replace this line with your code

Another option is to use the [Ace gapfiller UI](#ace-gapfiller-ui), which allows students
to edit only in a set of provided gaps in a program.

If you are new to writing templates, whether for one question or for a question type of your own
(see later), it is recommended that you start
with a per-test template, and move to a combinator template only when you're
familiar with how things work and need the performance gain offered by a
combinator template.

## Template debugging

When writing a template, whether you are overriding one question's or writing a new question
type's, it is often helpful to check the *Template debugging* checkbox and to uncheck
the *Validate on save* checkbox. Save your question, then preview it. Whenever
you click the *Check* (or *Precheck* button, if it's enabled) you'll be shown
the actual code that is sent to the sandbox. You can then copy that into your
favourite IDE and test it separately.

If the question results in multiple submissions to the sandbox, as happens
by default when there is standard input defined for the tests or when any
test gives a runtime error, the submitted code for all runs will be shown.

## Using the template as a script for more advanced questions

It may not be obvious from the above that the template mechanism allows
for almost any sort of question where the answer can be evaluated by a computer.
In all the examples given so far, the student's code is executed as part of
the test process but in fact there's no need for this to happen. The student's
answer can be treated as data by the template code, which can then execute
various tests on that data to determine its correctness. The Python *pylint*
question type mentioned earlier is a simple example: the template code first
writes the student's code to a file and runs *pylint* on that file before
proceeding with any tests.

The per-test template for a simple `pylint` question type might be:

    import subprocess
    import os
    import sys

    def code_ok(prog_to_test):
        """Check prog_to_test with pylint. Return True if OK or False if not.
           Any output from the pylint check will be displayed by CodeRunner
        """
        try:
            source = open('source.py', 'w')
            source.write(prog_to_test)
            source.close()
            env = os.environ.copy()
            env['HOME'] = os.getcwd()
            cmd = ['pylint', 'source.py']
            result = subprocess.check_output(cmd,
                universal_newlines=True, stderr=subprocess.STDOUT, env=env)
        except Exception as e:
            result = e.output

        if result.strip():
            print("pylint doesn't approve of your program", file=sys.stderr)
            print(result, file=sys.stderr)
            print("Submission rejected", file=sys.stderr)
            return False
        else:
            return True

    __student_answer__ = """{{ STUDENT_ANSWER | e('py') }}"""
    if code_ok(__student_answer__):
        __student_answer__ += '\n' + """{{ TEST.testcode | e('py') }}"""
        exec(__student_answer__)

The Twig syntax {{ STUDENT\_ANSWER | e('py') }} results in the student's submission
being filtered by an escape function appropriate for the language Python, which escapes all
double quote and backslash characters with an added backslash.

Note that any output written to *stderr* is interpreted by CodeRunner as a
runtime error, which aborts the test sequence, so the student sees the error
output only on the first test case.

The full `python3_cosc121` question type is much more complex than the
above, because it includes many extra features, enabled by use of
[template parameters](#template-parameters).

Some other complex question types that we've built using the technique
described above include:

 1. An Octave question in which the template code, written in
    Python runs the student's Octave code, then runs the sample answer supplied within
    the question, extracts all the floating point numbers is both, and compares
    the numbers for equality to some given tolerance.

 1. A Python question where the student's code is actually a compiler for
    a simple language. The template code runs the student's compiler,
    passes its output through an assembler that generates a JVM class file,
    then runs that class with the JVM to check its correctness.

 1. A Python question where the students submission isn't code at all, but
    is a textual description of a Finite State Automaton for a given transition
    diagram; the template code evaluates the correctness of the supplied
    automaton.

 1. A much-more user-friendly version of the preceding question that uses the
    [Graph UI](#graph-ui) to allow students to draw finite-state automata graphically.

The first example makes use of two additional CodeRunner features not mentioned
so far:

  - the ability to set the Ace code editor, which is used to provide syntax
highlighting code-entry fields, to use a different language within the student
answer box from that used to run the submission in the sandbox.

  - the use of the QUESTION template variable, which contains all the
attributes of the question including its question text, sample answer and
[template parameters](#template-parameters).

Even more complex question types can be created by making use of the [HTML UI](#the-html-ui),
which allows almost arbitrarily complex user interfaces to be
constructed. See for example the Parsons Problem and RoboTurtle questions on the
[CodeRunner site](https://coderunner.org.nz). 

### Twig Escapers

As explained above, the Twig syntax {{ STUDENT\_ANSWER | e('py') }} results
in the student's submission
being filtered by a Python escape function that escapes all
double quote and backslash characters with an added backslash. The
python escaper e('py') is just one of the available escapers. Others are:

 1. e('java'). This prefixes single and double quote characters with a backslash
    and replaces newlines, returns, formfeeds, backspaces and tabs with their
    usual escaped form (\n, \r etc).

 1. e('c').  This is an alias for e('java').

 1. e('matlab'). This escapes single quotes, percents and newline characters.
    It must be used in the context of Matlab's or Octave's sprintf, e.g.

        student_answer = sprintf('{{ STUDENT_ANSWER | e('matlab')}}');

 1. e('js'), e('html') for use in JavaScript and html respectively. These
    are Twig built-ins. See the Twig documentation for details.

Escapers are used whenever a Twig variable is being expanded within the
template to generate a literal string within the template code. Usually the
required escaper is that
of the template language, e.g. e('py') for a template written in Python.
Escapers must *not* be used if the Twig variable is to be expanded directly
into the template program, to be executed as is.

## Template parameters

When Twig is called to render the template it is provided with a set of
variables that we call the *Twig context*. The default Twig context for
per-test templates is defined in the section [Per-test templates](#per-test-templates);
the default context for combinator templates is exactly the same except that
the `TEST` variable is replaced by a `TESTCASES` variable which is just an
array of `TEST` objects.

The question author can enhance the Twig context for a given question or question
type by means of the *Template
parameters* field. This must be either a JSON string or a program in some
languages which evaluates to yield a JSON string. The latter option will be
explained in the section [Preprocessing of template parameters](#preprocessing-of-template-parameters)
and for now we will assume the author has entered the required JSON string
directly, i.e. that the Preprocessor drop-down has been set to *None*.

The template parameters string is a JSON object and its (key, value) attributes
are added to the `QUESTION.parameters` field of the `QUESTION` variable in
the Twig context. Additionally, if the *Hoist template parameters* checkbox is
checked (the default state), each (key, value) pair is added as a separate variable to the Twig context
at the top level.

The template parameters feature is very powerful when you are defining your
own question types, as explained in [Creating your own question types](#creating-your-own-question-types).
It allows you to write very general question types whose behaviour is then
parameterised via the template parameters. This is much better than overriding the template in
individual questions: a question that overrides its template stops following the question type
for that field, so a later improvement to the type has to be copied into every question that
overrode it.

For example, suppose we wanted a more advanced version of the *python3\_pylint*
question type that allows the pylint options to be set through template parameters.
We might also wish to insert a module docstring for "write a function"
questions. Lastly we might want the ability to configure the error message if
pylint errors are found.

The template parameters might be:

    {
        "isfunction": false,
        "pylintoptions": ["--disable=missing-final-newline", "--enable=C0236"],
        "errormessage": "Pylint is not happy with your program"
    }

The template for such a question type might then be:

    import subprocess
    import os
    import sys
    import re

    def code_ok(prog_to_test):
    {% if QUESTION.parameters.isfunction %}
        prog_to_test = "'''Dummy module docstring'''\n" + prog_to_test
    {% endif %}
        try:
            source = open('source.py', 'w')
            source.write(prog_to_test)
            source.close()
            env = os.environ.copy()
            env['HOME'] = os.getcwd()
            pylint_opts = []
    {% for option in QUESTION.parameters.pylintoptions %}
            pylint_opts.append('{{option}}')
    {% endfor %}
            cmd = ['pylint', 'source.py'] + pylint_opts
            result = subprocess.check_output(cmd,
                universal_newlines=True, stderr=subprocess.STDOUT, env=env)
        except Exception as e:
            result = e.output

        # Have to remove pylint's annoying config file output message before
        # checking for a clean run. [--quiet option in pylint 2.0 fixes this].
        result = re.sub('Using config file.*', '', result).strip()
        if result:
            print("{{QUESTION.parameters.errormessage | e('py')}}", file=sys.stderr)
            print(result, file=sys.stderr)
            return False
        else:
            return True


    __student_answer__ = """{{ STUDENT_ANSWER | e('py') }}"""
    if code_ok(__student_answer__):
        __student_answer__ += '\n' + """{{ TEST.testcode | e('py') }}"""
        exec(__student_answer__)

If *Hoist template parameters* is checked, all `QUESTION.parameters.` prefixes
can be dropped.


### Twigging the whole question

Sometimes question authors want to use template parameters to alter not just
the template of the question but also its text, or its test case or indeed
just about any part of it. This is achieved by use of the *Twig all* checkbox.
If that is checked, all parts of the question can include Twig expressions.
For example, if there is a template parameter *functionname*, defined as, say,

    { "functionname": "find_first"}

the body of the question might begin

Write a function `{{ functionname }}(items)` that takes a list of items as a
parameter and returns the first ...

The test cases would then also need be parameterised, e.g. the test code might
be

    {{ functionname }}([11, 23, 15, -7])

The *Twig all* capability is particularly useful when randomising questions, as explained
in the following sections.

### Preprocessing of template parameters

As mentioned earlier, the template parameters do not need to be hard coded;
they can be procedurally generated when the question is first initialised,
allowing for the possibility of random variants of a question or questions
customised for a particular student. The question author chooses how to generate
the required template parameters using the *Preprocessor* dropdown in the
*Template controls* section of the question editing form.

#### Preprocessing with Twig

The simplest and
by far the most efficient option is *Twig*. Selecting that option results in
the template parameters field being passed through Twig to yield the JSON
template parameter string. That string is decoded from JSON to PHP,
to yield the Twig context
for all subsequent Twig operations on the question. When evaluating the
template parameters with Twig the only context is the
[STUDENT variable](#the-twig-student-variable). The output of that initial
Twig run thus provides the context for subsequent evaluations of the question's
template, text, test cases, etc.

As a simple example of using Twig as a preprocessor for randomising questions
we might have a template parameters field like

    { "functionname": "{{ random(["find_first", "get_first", "pick_first"]) }}" }

which will evaluate to one of

    { "functionname": "find_first"}

or

    { "functionname": "get_first"}

or

    { "functionname": "pick_first"}


If the Twig variable *functionname* is then used throughout the question
(with Twig All checked), students will get to see one of three different
variants of the question.

The topic of randomisation of questions, or customising
them per student, is discussed in more length in the section
[Randomising questions](#randomising-questions).

#### Preprocessing with other languages

When randomising questions you usually expect to get different outputs from
the various tests. Computing the expected outputs for some given randomised
input parameters can be difficult in Twig, especially when numerical calculations
are involved. The safest approach is to precompute offline a limited set of variants
and encode them, together with the expected outputs, into the twig parameters.
Then Twig can simply select a specific variant from a set of variants as shown
in the section [Miscellaneous tips](#miscellaneous-tips).

An alternative approach is to compute the
template parameters in an alternative language of your choice - one that is supported
by the sandbox (Jobe) server, e.g. Python,
Java etc. You set the template parameter Preprocessor language
to your chosen language and fill the template parameters field with a program
in that language. The standard output from that program must be a JSON string
containing all the required template parameters. This is a very powerful method and makes
complex randomisation much easier than in Twig.

However, using a template preprocessor other than Twig suffers from one major disadvantage.
The evaluation of the template parameters takes place on the sandbox server, and when a student
starts a quiz, all their questions using this form of randomisation initiate a run
on the sandbox server and cannot even be displayed until the run completes. If
you are running a large test or exam, and students all start at the same time,
there can be thousands of jobs hitting the sandbox server within a few seconds.
This is almost certain to overload it! Caveat emptor!

Using a template preprocessor other than Twig should be safe for lab and assignment use,
when students are not all starting the quiz at the same time. We have also used
it cautiously in exams
at the University of Canterbury with courses of a few hundred students, but have
been careful to ensure that not too many questions in the exam use this
randomisation method. We have also mitigated the sandbox server overload risk by spreading
the exam start times for students over several minutes. Lastly, we have multiple
separate 8-core sandbox (Jobe) servers to give us a high throughput. Multiple
Jobe servers are supported by listing them all, separated by a semicolon, in
the CodeRunner settings Jobe server URL field.

If, despite the above warnings, you still wish to use this approach, here's how.

#### The template parameter preprocessor program

The template parameter program must print to standard output a single valid JSON string,
which then is used in exactly the same way as if it had been entered into the
template parameter field as pure JSON with no preprocessor. The program is given
command line arguments specifying the random number seed that it must use
and the various attributes of the student. For example, it should behave as if
invoked from a Linux command line of the form:

    blah seed=1257134 id=902142 username='amgc001' firstname='Angus' lastname='McGurk' email='angus@somewhere.ac' quizname='exam2025' quiztags='exam,test'

The command line arguments are

 1. Seed (int): the random number seed. This *must* be used for any randomisation and
the program *must* generate the same output when given the same seed.
 1. Student id number (int)
 1. Student username (string)
 1. Student first name (string)
 1. Student last name (string)
 1. Student email address (string)
 1. The quiz name (string)
 1. The quiz tags (string) - a comma-separated list of normalised tags

 The quizname is present only when a question is running in a quiz. Otherwise, say during validation or preview, it is absent.

 The quiztags parameter is present only when the question is running in a quiz *and* has a non-empty set of tags.

The student parameters can be ignored unless you wish to customise a question
differently for different students in such a way that a given student always gets
the same version of a question no matter how many times they meet it or attempt it;
see [ randomising per-student](#randomising-per-student-rather-than-per-question-attempt).

Likewise the two quiz parameters can be ignored unless you wish to customise the
question's behaviour according to the quiz and/or its tags.

Here, for example, is a Python preprocessor program that could be used to
ask a student to write a function that has 3 variant names to print the
student's first name:

    import sys, json, random
    args = {param.split('=')[0]: param.split('=')[1] for param in sys.argv[1:]}
    random.seed(args['seed'])
    func_name = ['welcome_me', 'hi_to_me', 'hello_me'][random.randint(0, 2)]
    first_name = args['firstname']
    print(json.dumps({'func_name': func_name, 'first_name': first_name}))

The question text could then say:

    Write a function {{ func_name }}() that prints a welcome message of the
    form "Hello {{ first_name }}!".

Note that this simple example is chosen only to illustrate
the technique. It is a very bad example of *when* to use
a preprocessor, as the job is more easily and more efficiently done in Twig,
as explained in the section [Randomising questions](#randomising-questions).
Use of a non-Twig preprocessor is best suited to complex randomisation that is
difficult or impossible in Twig, or when you need to use the same language
as that of the question itself to ensure that the evaluation of any
expression is exactly correct.

Note, too, that *Twig All* must be set.

#### The Evaluate per run option
When you select a preprocessor other than Twig, a checkbox 'Evaluate per
run' is shown, and is initially unchecked. This controls when the preprocessor
gets called. If you are using the template preprocessor for randomisation or
for per-student customisation,
you must check this option so that the preprocessor is invoked for each
student when they start their attempt. As explained above, this can have serious
load implications.

However, if you are using the template preprocessor for other purposes,
e.g. to compute values within the question text in a non-randomised question
without using
an offline program you can leave *Evaluate per run* unchecked. In this case
the template parameters will be computed only once, when the
question is saved.

This approach can also be used to compute the expected output
values in the "For example" table. However, you then either need to replicate the
sample answer within the template parameters program, or have that program
define the sample answer as a string which it both uses internally to compute the
expected outputs and which it also returns as one of the template parameters.
This is clumsy and not generally recommended, except when using randomisation.
It is usually much easier and safer to leave the Expected field
empty and Validate on Save checked; when the question is saved, you will then
be presented with the buttons to click to fill in the missing expected values.
But you'd better be sure your sample answer is correct!

### The Twig TEST variable

The template variable `TEST`, which is defined in the Twig context only when
Twig is rendering a per-test template, contains the following attributes:

 * `TEST.testtype` The type of test, relevant only when Precheck is enabled
for the question and is set to *Selected* so that the author has control over
which tests get run. 0 denotes "run this test only when *Check* is clicked, 1 denotes "run this
test only when *Precheck* is clicked" and 2 denotes "always run this test".
 * `TEST.testcode` The code for this test.
 * `TEST.extra` Whatever text was entered by the author into the Extra field of this test.
 * `TEST.stdin` The standard input (as a text string) to be used when running this test. This
isn't generally needed by the question author because CodeRunner by default copies it to
a file and sets standard input to use that file when running the test.
 * `TEST.expected` The expected output when running this test.
 * `TEST.useasexample` True (1) if the "Use as example" checkbox is checked for
this test, resulting in the test case being displayed to the student in the
"For example" table. 
 * `TEST.display` One of the string values "SHOW", "HIDE", "HIDE_IF_SUCCEED" or
"HIDE_IF_FAIL".
 * `TEST.hiderestiffail` True (1) if the "Hide rest if fail" checkbox is checked
for this test.
 * `TEST.mark` How many marks to allocate to this test. Meaningful only if
not using "All or nothing" grading.

### The Twig TESTCASES variable

The template variable `TESTCASES`, which is defined in the Twig context only when
Twig is rendering a combinator template, is just a list of TEST objects, as
explained earlier.

### The Twig QUESTION variable

The template variable `QUESTION` is an object containing a
subset of the fields of the PHP question object.

The most important fields are:

 * `QUESTION.parameters` A Twig object whose (key, value) pairs are the
    result of merging the evaluated template parameters of the prototype with those
    of the question itself. These template parameters
    can either by used in Twig code like

        {{ QUESTION.parameters.someparam }}
    
    or, if *hoisttemplateparams* was set in the question authoring form, simply as

        {{ someparam }}.

  * `QUESTION.uiparameters` A Twig object whose (key, value) pairs are the
    result of merging the UI parameters of the prototype with those
    of the question itself. These template parameters
    must be referenced in Twig code like

        {{ QUESTION.uiparameters.someparam }};

    they are not available as hoisted global variables.

  * `QUESTION.answer` The supplied sample answer (null if not explicitly set).

Other fields are:

 * `QUESTION.name` The name of the question.
 * `QUESTION.generalfeedback` The contents of the general feedback field in the
    question authoring form.
 * `QUESTION.generalfeedbackformat` The format of the general feedback. 0 = moodle,
   1 = HTML, 2 = Plain, 3 = Wiki, 4 = Markdown.
 * `QUESTION.questiontext` The question text itself
 * `QUESTION.answerpreload` The string that is preloaded into the answer box.
 * `QUESTION.stepinfo`. An object with info regarding the current step. Attributes
   are *preferredbehaviour*, *numchecks*, *numprechecks* and *fraction* being respectively the
   behaviour set for the quiz in which the question is running, the number
   of times the user has clicked *Check* prior to this submission, the number
   of times the user has clicked *Precheck* prior to this submission, and the
   best fraction (0 - 1) the student has achieved so far
   on this question (not including this submission). Additionally, if a
   combinator template grader is being used and the question author has chosen
   to report the grader state in a previous submission, a string-valued attribute
   *graderstate* may be present. The use of this is entirely over to the question
   author. See under [combinator-template grading](#combinator-template-grading).
 * `QUESTION.language` The language being used to run the question in the sandbox,
e.g. "Python3".
 * `QUESTION.precheck` The setting of the precheck dropdown: 0 = no precheck, 1 = empty,
2 = precheck examples, 3 = precheck selected, 4 = all.
 * `QUESTION.hidecheck` True if the *Hide check* checkbox is set.
 * `QUESTION.iscombinatortemplate` True if this is a combinator question.
 * `QUESTION.penaltyregime` The penalty regime for this question.
 * `QUESTION.globalextra` Extra data for use by template authors, global to all tests.
 * `QUESTION.prototypeextra` Extra data for use by prototypes or by a question that
   overrides the template.
 * `QUESTION.useace` '1'/'0' if the ace editor is/is not in use.
 * `QUESTION.acelang` The language for the Ace editor to use for syntax colouring etc.
 * `QUESTION.allowmultiplestdins` True if the author has requested all tests
be run in a single sandbox submission despite the existence of standard input
in the questions.
 * `QUESTION.sandbox` The sandbox being used, e.g. "jobesandbox".
 * `QUESTION.grader` The PHP grader class being used, e.g. "EqualityGrader".
 * `QUESTION.allornothing` True if all-or-nothing grading has been requested.
 * `QUESTION.cputimelimitsecs` The allowed CPU time (null unless explicitly set).
 * `QUESTION.memlimitmb` The allowed memory in MB (null unless explicitly set).
 * `QUESTION.sandboxparams` The JSON string used to specify the sandbox parameters
in the question authoring form (null unless explicitly set).
 * `QUESTION.uiplugin` The UI plugin in use.
 * `QUESTION.resultcolumns` The JSON string used in the question authoring
form to select which columns to display, and how to display them (null
unless explicitly set).
 * `QUESTION.attachments` How many attachments are allowed. -1 means unlimited.
 * `QUESTION.attachmentsrequired` The minimum number of attachments that must
be included in a submission.
 * `QUESTION.displayfeedback` Controls the feedback display (result table).
0 to allow display of specific feedback to be controlled by the quiz's
review options, 1 to force display, 2 to force hide.

Most of these are effectively read only - assigning a new value within the
template to the `cputimelimitsecs` attribute does not alter the actual run time;
the assignment statement is being executed in the sandbox after all resource
limits have been set. The question author can however directly alter all
the above question attributes directly in the question authoring form.


### The Twig STUDENT variable

The template variable `STUDENT` is an object containing a subset of the fields of the
PHP user object. The fields/attributes of STUDENT are:

 * `STUDENT.id` The unique internal id of the current user (an integer).
 * `STUDENT.username` The unique internal username of the current user.
 * `STUDENT.firstname` The first name of the current user.
 * `STUDENT.lastname` The last name of the current user.
 * `STUDENT.email` The email address of the current user.


### The Twig QUIZ variable

The template variable `QUIZ` is an object containing information about the
quiz in which a question is currently running. The fields/attributes of QUIZ are:

* `QUIZ.name` The name of the quiz (a string) or the empty string if the question is not running within a quiz (e.g. during validation or preview).
* `QUIZ.tags` An array of the normalised tags of the current quiz, empty if the question is not running within a quiz.

If the question is not running within in a quiz, e.g. during question
validation or preview, the `name` attributes is the empty string and `tags` is an empty list.


## Use of the Precheck button

The question authoring form allows the author to provide students
with a *Precheck* button in addition to the normal *Check* button. 
This is intended to allow students to do a penalty-free preliminary sanity check
on their submission. The form of the sanity check can be controlled
by the question author, but in the simplest case it is just a syntax
check on their code.

When the Precheck button is
clicked, the answer is submitted for grading in the normal way except:

  1. A Twig variable IS_PRECHECK is set to True. This is typically used by
     template graders to control the feedback that is given to the student
     when prechecking versus when doing a full check.
  1. The set of testcases to be run is restricted according to the setting of
     the Precheck dropdown menu in the authoring form. Options are:
     * Empty: The list of testcases is a single empty testcase, which is
      a hidden test with the empty string for testcode, stdin, expected and extra.
     * Examples. The set of testcases is all the ones with the *Use as example*
      checkbox checked.
     * Selected. If this option has been chosen, each test case has a dropdown
      menu labelled *Precheck test type*, with options *Check only*, *Precheck only*
      and *Both*. The set of cases on a Precheck is then all those marked either
      *Precheck only* or *Both*, while the set of cases on a full Check is
      all those marked either *Check only* or *Both*.
     * All. All testcases are included, as with a normal Check. This is
      meaningful only if the question author has made use of the IS_PRECHECK
      Twig variable to provide different feedback from the normal.

The feedback presented to the student contains the output from the run,
as with a full check, but no marking takes place, so there are no penalties.
Additionally the correctness of the Precheck is indicated to the student by
a striped background shading that is blue for an OK submission and red for a
failed one. There may also be a "Precheck failed" warning message.

The correctness of the precheck is determined as follows.

  1. If the *Empty* precheck option has been set, and a combinator template grader has
     not been used, any output (which is usually
     compile errors) is taken to denote a failed precheck. In this case, there is also
     an extra "Precheck failed" or "Precheck passed" message.
  1. If a combinator template grader is being used, the Precheck is deemed correct
     if the returned *Fraction* is 1. 
  1. In all other cases, i.e. when a subset of test cases is being run, the
     Precheck is correct only if all tests pass.

## Randomising questions

As explained in the section [Preprocessing with Twig](#preprocessing-with-twig),
randomisation is achieved through a template parameter pre-process that
generates a randomised set of template parameters. The various template parameters
are then used throughout the question, by setting the *Twig All* checkbox.

Although there are many different template parameter preprocessors available,
the rest of this discussion will focus only on the use of Twig as the preprocessor.
The use of alternative languages as preprocessors is sometimes useful when
different template parameters have dependencies that are not easily computed by
Twig. However, because preprocessing has to be done on the Jobe sandbox when a question
is first instantiated use of a preprocessor other than Twig can have a huge
performance impact at the start of a test or exam, so use of non-Twig preprocessors
should be used with caution.

As a trivial example of randomisation, consider a generalisation of a `Hello world`
program that asks students to write a program that prints `Hello <name>`,
where there are many different values for `name`. A Python version of the above
example above is easily achieved,
albeit with only four different names, as follows:

1. Set the template parameters field of the question authoring form to

        { "name": "{{ random(["Bob", "Carol", "Ted", "Alice"]) }}" }

1. Set the *Preprocessor* dropdown to Twig so that the template parameters are
   run through Twig to generate the JSON object that will define the Twig
   environment used to process all the other question fields.

1. Turn on the *Twig All* checkbox, so that all fields of the question will
   get processed by Twig, once the template parameters have been set up.

1. Check that the *Hoist template parameters* checkbox is on. It's off only for 
   very old questions.

1. Set the question text to *Write a program that prints `Hello {{ name }}`*

1. Set the expected output of the first test case to `Hello {{ name }}`

1. Set the sample answer to `print("Hello {{name}}")`

The underlying mechanism will now be explained in more detail. It assumes
the reader already understands the basic workings of CodeRunner, in particular
how the [Twig template engine](http://twig.sensiolabs.org/) is used to
convert the question's template into an executable program and how that
process can be parameterised by use of CodeRunners *template parameters*


### How it works

When a student starts a Moodle quiz, an instance of each quiz question is generated.
As each quiz question is instantiated, certain variables need to be defined,
such as the order in which shuffled options will be presented in a multichoice
question. These variables are essentially "frozen" throughout the lifetime of that particular
question instance, including when it is subsequently reviewed or regraded.

When a CodeRunner question is instantiated with the template parameters preprocessor
set to *Twig*, the template parameters field is
processed by the Twig template engine. It is assumed that the template parameters
field includes some embedded Twig, which will make
at least one call to the Twig *random* function. This results in one or more
template parameters having randomised values. The above example shows a case
in which the template parameter "name" is assigned a randomly-chosen value
from a list of options. Another common variant is

    { "number": {{ 5 + random(7) }} }

which will result in the template parameter *number* having a uniformly
distributed integer value in the
range 5 to 12 inclusive.

If the *Twig All* checkbox for the question is checked,
all other text fields of the question, except for the template
itself, are processed by Twig directly after the template parameters field
has been Twigged. This yields new values for the question text, test cases etc,
which are used
throughout the question's lifetime. At that point the question is ready for
display to the student. 

The Twig environment used when processing
all these
other fields is that defined by the processed template parameters field.

It is usual to click the *Twig All* checkbox with randomised questions, as otherwise only
the question template will be subject to randomisation, which isn't usually appropriate.
Note that the question template is not processed by Twig until later, when the student clicks
the check button. Only then is the Twig STUDENT_ANSWER variable, needed by 
the template, available.

### Randomising per-student rather than per-question-attempt

CodeRunner adds a new function *set_random_seed(seedvalue)* to Twig. This
is a call through to the underlying PHP *mt_srand* function to define the
state of the pseudo random number generator. The return value is the empty string.
If a call to this function is
made from within the Twigged template parameters before any calls are made
to the *random* function, the same sequence of randomisations will be
performed every time the question is attempted. If the *id* field of the
Twig STUDENT variable
is used as the seed value, the effect is then that a particular
student only ever sees one variant of the question, no matter how often they
attempt a question. A typical use might be to begin the template parameters
with the line

    {{- set_random_seed(STUDENT.id) -}}

Tip: don't add this line until you've checked out several variants of the
question, because once you've added it, you'll only ever see the one variant
yourself.

### An important warning about editing template parameters

The above description is a slight simplification. It implies that all the
Twig-expanded template parameters are recorded within the question instance and
frozen throughout the question lifetime. Such an approach, while technically
"correct", creates problems for question authors who, after a quiz has gone
live, discover they need to make changes to the *non-randomised* template
parameters. For example, a template parameter that sets a limit on the allowed
number of lines of code might turn out to be too restrictive. The
author might wish to raise the limit and
regrade existing submissions with the changed parameters.
If the parameters were strictly frozen, this
wouldn't be possible. So instead the implementation records only the random number
seed, and rebuilds the set of template parameters whenever the question is
reloaded from the database.

However, it is *vital* that question authors do not make any changes that might
alter the randomised template parameters once a quiz has gone live. For example,
re-ordering the randomised parameters will result in their being given
different values when the question is reloaded. The student will then see
a different question, to which their answer is no longer correct. Regrading
would then result in their getting zero marks for a question they have already
passed. Even if they've submitted and closed the quiz, they will find, if they
subsequently review it, that their answer doesn't match the question.

To recap: *once a quiz has gone live, you must ensure that any editing of
the template parameters does not alter the randomisation behaviour*.

Caveat Emptor.

### Hoisting the template parameters

Prior to the implementation of randomisation, template parameters were used
only within the template, where it was standard practice to
refer to template parameters with the syntax {{QUESTION.parameters.x}} where
*x* is a parameter. However, that syntax becomes very clumsy when the same
parameters is being used in lots of different places within the question.
There is now a checkbox *Hoist template parameters* in the *Template parameters*
section of the question authoring form, which copies the
template parameters into the Twig global name space, where STUDENT_ANSWER,
TEST etc reside. The variable *x* can then be inserted into the text simply
by writing `{{ x }}`.

C++ programmers might wish to think of this as similar to
the line

    using namespace std;

Hoisting of template parameters now defaults to true.

### Miscellaneous tips

1. Read the Twig documentation!

1. Check out the sample questions in the question export file
   `randomisationexamples.xml` in the CodeRunner *samples* folder.

1. Sometimes you need a set of random variables to be "coupled". For example
    you might want an `animal` to be one of `dog`, `cat`, `cow` and an associated
    variable `sound` to be respectively `woof`, `miaow`, `moo`. Three ways of achieving
    this are are with a template parameter field (which has to evaluate to a JSON object)
    are as follows:

    a) Create a single random `index` variable and use that to index into
       separate animal and sound lists. For example:

        {
            {% set index = random(2) %}
            "animal": "{{ ["Dog", "Cat", "Cow"][index] }}",
            "sound":  "{{ ["Woof", "Miaow", "Moo"][index] }}"
        }

    b) Select an animal at random from a list of Twig 'hash' objects, then plug
       each of the animal attributes into the JSON record. For example:

        {
            {% set obj = random([
                {'name': 'Dog', 'sound': 'Woof'},
                {'name': 'Cat', 'sound': 'Miaow'},
                {'name': 'Cow', 'sound': 'Moo'}
            ]) %}
            "animal": "{{ obj.name }}",
            "sound":  "{{ obj.sound }}"
        }


    c) Select an animal at random from a list of Twig 'hash' objects as above,
       but then json_encode the entire object as a single template parameter.
       For example

        {
            {% set animal = random([
                {'name': 'Dog', 'sound': 'Woof'},
                {'name': 'Cat', 'sound': 'Miaow'},
                {'name': 'Cow', 'sound': 'Moo'}
            ]) %}
        }
        "animal": {{ animal | json_encode }}


    In the last case, the template parameters will be referred to as
    `{{ animal.name }}` and `{{ animal.sound }}` instead of `{{ name }}` and `{{ sound }}`.

1. Since the Twig output must be JSON, and newlines aren't allowed in JSON
   strings, you may find the Twig whitespace control modifiers (`{{-` and `-}}`)
   useful in more complex Twig programs. As an example, the following Twig
   code uses a recursive macro plus whitespace control modifiers to
   generate a JSON structure that defines a value `expression`, which
   is a random fully-parenthesised infix expression.

        {% macro randomexpr(depth) %}
        {% from _self import randomexpr as expr %}
        {% if depth >= 5 %}{# Leaf nodes are random operands #}
            {{- random(["a", "b", "c", "d"]) -}}
        {% else %}{# Internal nodes are of the form ( expr op expr ) #}
            {{- '(' -}}
            {{- expr(depth + 1 + random(3)) -}}
            {{- random(['*', '/', '+', '-']) -}}
            {{- expr(depth + 1 + random(3)) -}}
            {{- ')' -}}
        {% endif %}
        {% endmacro %}

        {% import _self as exp %}
        { "expression": "{{ exp.randomexpr(0) }}"}


    This generates expressions like

        (((c+b)+d)-(a*((c-a)-d)))

    and

        (((a/(a-d))-(c/b))+(d+(((d/c)/d)*(c+a))))

1. There are a few useful online Twig experimentation sites that allow
   you to enter your template parameter field, click Run, and see the resulting
   JSON. For example [here](https://twig.symfony.com/play) and [here](https://fiddle.nette.org/twig/).
   
   Alternatively, you can set up a trivial question that simply prints
   the values of the QUESTION.parameters Twig variable. For example (in Python3)

       print("""{{QUESTION.parameters | json_encode}}""")

## Grading with templates

Grading of student submissions can be problematic in some situations.
For example, you may need to
ask a question where many different valid program outputs are possible, and the
correctness can only be assessed by a special testing program. Or
you may wish to subject
a student's code to a very large
number of tests and award a mark according to how many of the test cases
it can handle. The usual exact-match
grader cannot handle these situations.

For such cases the *TemplateGrader* option
can be selected in the *Grading* field of the question authoring form, after unticking
*Inherit* beside it. The template
code then has a somewhat different role: the output from running the expanded
template program is required to be a JSON string that defines the mark allocated
to the student's answer and
provides appropriate feedback.

A template grader
behaves in two very different ways depending on whether the template is a
per-test template or a combinator template.

### Per-test-case template grading

When the template is a per-test template and a TemplateGrader is selected, the
output from the program must be a JSON string that defines one row of the
test results table. [Remember that per-test templates are expanded and run
once for each test case.] The JSON object must contain
at least a 'fraction' field, which is multiplied by TEST.mark to decide how
many marks the test case is awarded. It should usually also contain a 'got'
field, which is the value displayed in the 'Got' column of the results table.
The other columns of the results table (testcode, stdin, expected) can, if desired, also
be defined by the template grader and will then be used instead of the values from
the test case. As an example, if the output of the program is the string

    {"fraction":0.5, "got": "Half the answers were right!"}

half marks would be
given for that particular test case and the 'Got' column would display the
text "Half the answers were right!".

For even more flexibility the *Result columns* field in the *Template and result table*
section of the question editing
form can be used to customise the display of the test case in the result
table. That field allows the author to define an arbitrary number of arbitrarily
named result-table columns and to specify using *printf* style formatting
how the attributes of the grading output object should be formatted into those
columns. For more details see the section on [result-table customisation](#customising-the-result-table).

Writing a grading template that executes the student's code is, however,
rather difficult as the generated program needs to be robust against errors
in the submitted code. The template-grader should always return a JSON object
and should not generate any stderr output.

Although template graders can be written in any language, we recommend
writing them in Python, regardless of
the language in which the student answer is written. Python's subprocess
module can be used to execute the student code plus whatever test code is required.
This ensures that errors in the syntax  or runtime errors in the student code
do not break the template program itself, allowing it to output a JSON
answer regardless. Some examples of per-test template graders are given in
the section *Template grader examples*.

Sometimes the author of a template grader wishes to abort the testing of the
program after a test case, usually the first, e.g. when pre-checks on the
acceptability of a student submission fail. This can be achieved by defining
in the output JSON object an extra attribute `abort`, giving it the boolean
value `true`. If such
an attribute is defined, any supplied `fraction` value will be ignored, the
test case will be marked wrong (equivalent to `fraction = 0`) and all further
test cases will be skipped. For example:

`{"fraction":0.0, "got":"Invalid submission!", "abort":true}`

Note to Python programmers: the Python boolean literals are `True` and `False` but the
JSON boolean literals are `true` and `false`. The superficial similarity of JSON objects
to Python dictionaries is also confusing. Usually, in Python, you will generate
the JSON objects using the `dumps` function in the `json` module, passing it a
Python dictionary, further adding to the confusion!

For example, to generate the above JSON output (with lower case `t` in `true`)
you would write

`print(json.dumps({"fraction":0.0, "got":"Invalid submission!", "abort":True}))`


### Combinator-template grading

The ultimate in grading flexibility is achieved by use of a "Combinator
template grader", i.e. a TemplateGrader with the `Is combinator` checkbox checked.
In this mode, the JSON string output by the template grader
should again contain a 'fraction' field, this time for the total mark,
and may contain zero or more of the following attributes:

 1. `prologuehtml`: this is html that is displayed before the (optional) result table.

 1. `epiloguehtml`: this is html that is displayed after the (optional) result table.

 1. `instructorhtml`: this is like `epiloguehtml` except that it is visible only to
    instructors.

 1. `testresults`: is a list of lists used to display a result table similar to
    that displayed by the built-in question types. The first row is the column-header
    row and all other rows define the table body. Two special column header values exist: `iscorrect`
    and `ishidden`. The `iscorrect` column(s) are used to display ticks or
    crosses for 1 or 0 row values respectively. The `ishidden` column isn't
    actually displayed but 0 or 1 values in the column can be used to turn on and
    off row visibility. Students do not see hidden rows but markers and other
    staff do.

 1. `columnformats`: this field is only meaningful if there is a `testresults` field.
    It is a list of format specifier strings, one per table column excluding the optional
    ishidden and iscorrect columns. Each format specifier
    should either be '%s', in which case all formatting is left to the renderer
    (which sanitises the field and encloses it in a &lt;pre&gt; element)
    or '%h' in which case the table cell is displayed directly without further
    processing. '%s' formatting is the default in the absence of an explicit
    `columnformats` field.

 1. `showoutputonly`: if set true, this results in the prologuehtml and
    epiloguehtml fields being displayed against a neutral background with the
    usual outcome message (e.g. "Passed all tests") suppressed. The mode is intended
    for use in pseudo-questions that can be used by students to experiment with a
    given bit of code. The 'fraction' attribute is not
    required and is ignored if given. Since a mark is still required by the framework
    when a question is checked, full marks are awarded regardless of the result of
    the run but questions of this sort would normally not contribute marks towards
    a student's grade.

 1. `showdifferences`: if set true, the standard 'Show differences' button
    will be displayed after the result table if full marks were not
    awarded to the question.

 1. `graderstate`: this is a string value that is stored in the database
    with the question attempt and is passed back to the combinator template grader
    code on the next attempt of that question as the field `graderstate` of the
    [`QUESTION.stepinfo`](#the-twig-question-variable) object.
    The use of this variable is entirely at the
    discretion of the question author; the facility is available only to allow
    question authors to grade a submission differently according to what was
    previously submitted. It could, for example, be a json-encoded record of the
    correctness of the different tests.
    
 1. `files`: this allows the question author to return
    temporary files that are displayed within the response page. It is
    a JSON object mapping filenames to the corresponding
    base4 encoded file contents. This parameter is intended primarily for returning image files
    that will be displayed in the feedback, but could have other uses. If a 'files'
    attribute is present, the files are written to the Moodle file area and
    URLs generated to reference those files. The URLs are then used to update any
    occurrences of the strings
    `src="filename"` or `href="filename"` within the `prologuehtml`, `testresults`,
    `epiloguehtml` and `instructorhtml` attributes to use the full URL instead of just the
    filename. Unmatched filenames are disregarded. Single quotes instead of double 
    quotes can also be used in the 'src' and 'href' attribute assignments.

    Files are timestamped so the same filename can be used unambiguously
    in multiple grade responses.
    
    **Warning**: the files created in this way
    are temporary in the sense that they will not survive a course
    backup/restore sequence. They should only be referenced from within
    the question grading response. If really needed after a course
    restore they can be regenerated by a regrade.

Combinator-template grading gives the user complete control of the feedback to
the student as well as of the grading process. The ability to include HTML
in the feedback allows for complex output containing SVG or images.

The combinator-template grader has available to it the full list of all
test cases and their attributes (testcode, stdin, expected, mark, display etc)
for use in any way the question author sees fit. It is highly likely that
many of them will be disregarded or alternatively have some meaning completely
unlike their normal meaning in a programming environment. It is also
possible that a question using a combinator template grader will not
make use of test cases at all. For example it might test the students code with
thousands of random tests and display just a few of the failing cases using
the result table.

## Template grader examples
In this section we look at two uses of a per-test-case template grader,
both implemented in Python3. The first example shows how we can grade a
student submission that isn't actually code to be run but is some text to
be graded by a program. The second example, which is a bit more complicated,
shows how we can test student code in a more complex manner than simply running
tests and matching the output against the expected output.

For a more comprehensive example, inspect the dotnet C# question prototype
in the distribution's
[unsupported question types](https://github.com/trampgeek/moodle-qtype_coderunner/tree/master/unsupportedquestiontypes) folder.

### A simple grading-template example
A simple case in which one might use a template grader is where the
answer supplied by the student isn't actually code to be run, but is some
sort of raw text to be graded by computer. For example,
the student's answer might be the output of some simulation the student has
run. To simplify further, let's assume that the student's answer is
expected to be exactly 5 lines of text, which are to be compared with
the expected 5 lines, entered as the 'Expected' field of a single test case.
One mark is to be awarded for each correct line, and the displayed output
should show how each line has been marked (right or wrong).

A template grader for this situation might be the following

    import json

    got = """{{ STUDENT_ANSWER | e('py') }}"""
    expected = """{{ TEST.expected | e('py') }}"""
    got_lines = got.split('\n')
    expected_lines = expected.split('\n')
    mark = 0
    if len(got_lines) != 5:
        comment = "Expected 5 lines, got {}".format(len(got_lines))
    else:
        comment = ''
        for i in range(5):
            if got_lines[i] == expected_lines[i]:
                mark += 1
                comment += "Line {} right\n".format(i)
            else:
                comment += "Line {} wrong\n".format(i)

    print(json.dumps({'got': got, 'comment': comment, 'fraction': mark / 5}))

Note that in the above program the Python *dictionary*

    {'got': got, 'comment': comment, 'fraction': mark / 5}

gets converted by the call to json.dumps to a JSON object string, which looks
syntactically similar but is in fact a different sort of entity altogether.
You should always use json.dumps, or its equivalent in other languages, to
generate a valid JSON string, handling details like escaping of embedded
newlines.

In order to display the *comment* column in the output JSON,
the question's *Result columns* field, in the *Template and result table* section of the
authoring form, should include that field and its column header, e.g.

    [["Expected", "expected"], ["Got", "got"], ["Comment", "comment"], ["Mark", "awarded"]]

Note that the 'awarded' value, which is what is displayed in the 'Mark' column,
is by default computed as the product of the
fraction and the number of marks allocated to the particular test case. You can
alternatively include an 'awarded' attribute in the JSON but this is not
generally recommended; if you do this, make sure that you award a mark in the
range 0 to the number of marks allocated to the test case.

The following two images show the student's result table after submitting
a fully correct answer and a partially correct answer, respectively.

![right answer](images/15-selection_052.png)

![partially right answer](images/15-selection_053.png)

### A more advanced grading-template example
A template-grader can also be used to grade programming questions when the
usual graders (e.g. exact or regular-expression matching of the program's
output) are inadequate.

As a simple example, suppose the student has to write their own Python square
root function (perhaps as an exercise in Newton-Raphson iteration?), which is
to be named *my_sqrt*. Their function is required to return an answer that
is within an absolute tolerance of 0.000001
of the correct answer. To prevent them from using the math module, any use
of an import statement would need to be disallowed but we'll ignore that aspect
in order to focus on the grading aspect.

The simplest way to deal with this issue is to write a series of testcases
of the form

    approx = my_sqrt(2)
    right_answer = math.sqrt(2)
    if math.abs(approx - right_answer) < 0.00001:
        print("OK")
    else:
        print("Fail (got {}, expected {})".format(approx, right_answer))

where the expected output is "OK". However, if one wishes to test the student's
code with a large number of values - say 100 or more - this approach becomes
impracticable. For that, we need to write our own tester, which we can do
using a template grader.

Template graders that run student-supplied code are somewhat tricky to write
correctly, as they need to output a valid JSON record under all situations,
handling problems like extraneous output from the student's code, runtime
errors or syntax error. The safest approach is usually to run the student's
code in a subprocess and then grade the output.

A per-test template grader for the student square root question, which tests
the student's *my_sqrt* function with 1000 random numbers in the range
0 to 1000, might be as follows:

    import subprocess, json, sys
    student_func = """{{ STUDENT_ANSWER | e('py') }}"""

    if 'import' in student_func:
        output = 'The word "import" was found in your code!'
        result = {'got': output, 'fraction': 0}
        print(json.dumps(result))
        sys.exit(0)

    test_program = """import math
    from random import uniform
    TOLERANCE = 0.000001
    NUM_TESTS = 1000
    {{ STUDENT_ANSWER | e('py') }}
    ok = True
    for i in range(NUM_TESTS):
        x = uniform(0, 1000)
        stud_answer = my_sqrt(n)
        right = math.sqrt(x)
        if abs(right - stud_answer) > TOLERANCE:
            print("Wrong sqrt for {}. Expected {}, got {}".format(x, right, stud_answer))
            ok = False
            break

    if ok:
        print("All good!")
    """
    try:
        with open('code.py', 'w') as fout:
            fout.write(test_program)
        output = subprocess.check_output(['python3', 'code.py'],
            stderr=subprocess.STDOUT, universal_newlines=True)
    except subprocess.CalledProcessError as e:
        output = e.output

    mark = 1 if output.strip() == 'All good!' else 0
    result = {'got': output, 'fraction': mark}
    print(json.dumps(result))

The following figures show this question in action.

![right answer](images/23-selection_061.png)
![Insufficient iterations](images/23-selection_060.png)
![Syntax error](images/23-selection_062.png)


Obviously, writing questions using template graders is much harder than
using the normal built-in equality based grader. It is usually possible to
ask the question in a different way that avoids the need for a custom grader.
In the above example, you would have to ask yourself if it mightn't have been
sufficient to test the function with 10 fixed numbers in the range 0 to 1000
using ten different test cases of the type suggested in the third
paragraph of this section.

## Customising the result table

The output from the standard graders is a list of so-called *TestResult* objects,
each with the following fields (which include the actual test case data):

    testcode      // The test that was run (trimmed, snipped)
    iscorrect     // True iff test passed fully (100%)
    expected      // Expected output (trimmed, snipped)
    mark          // The max mark awardable for this test
    awarded       // The mark actually awarded.
    got           // What the student's code gave (trimmed, snipped)
    stdin         // The standard input data (trimmed, snipped)
    extra         // Extra data for use by some templates


The *Result columns* field, in the *Template and result table* section of the authoring form,
controls which of these fields are used, how the columns are headed and how the data from each
field is formatted into the result table. Like every other setting it is inherited from the
question type until you untick *Inherit*, so a result table that suits a whole family of
questions belongs on the type rather than on each question.

By default the result table displays
the testcode, stdin, expected and got columns, provided the columns
are not empty. Empty columns are dropped from the table.
You can change the default, and/or the column headers
by entering a value for *result_columns* (leave blank for the default
behaviour). If supplied, the result_columns field must be a JSON-encoded
list of column specifiers.

The default value in English is

    [["Test", "testcode"], ["Input", "stdin"], ["Expected", "expected"], ["Got", "got"]]

The column headers are language dependent.

### Column specifiers

Each column specifier is itself a list,
typically with just two or three elements:

 1. The column header
 2. Usually the field from the TestResult
    object being displayed in the column (one of those values listed above)
 3. [Optional] An `sprintf` format string used to display the field.

Per-test template graders can add their
own fields, which can also be selected for display.

It is also possible
to combine multiple fields into a column by adding extra fields to the
specifier: these must precede the `sprintf` format specifier, which then
becomes mandatory. For example, to display a `Mark Fraction` column in the
form `0.74 out of 1.00`, a column format specifier of `["Mark Fraction", "awarded",
"mark", "%.2f out of %.2f"]` could be used.

### HTML formatted columns

As a special case, a format
of `%h` means that the test result field should be taken as ready-to-output
HTML and should not be subject to further processing; this can be useful
with custom-grader templates that generate HTML output, such as
SVG graphics, and we have also used it in questions where the output from
the student's program was HTML.

NOTE: `%h` format requires PHP >= 5.4.0 and Libxml >= 2.7.8 in order to
parse and clean the HTML output.

### Default result columns

The default value of *result_columns*  is:

`[["Test", "testcode"], ["Input", "stdin"], ["Expected", "expected"], ["Got", "got"]]`.

## User-interface selection

For normal programming questions, the Ace editor is used both for
author editing of the templates and for the student answer.
The Ace editor is a JavaScript module that provides a programmer-friendly
view of the underlying textual student answer. It does
syntax colouring, bracket matching, auto indent and many other programmer-oriented
capabilities.

Sometimes question authors ask questions in which the answer is not in fact
program code. For example, it might be a textual representation of an FSM
(finite state machine). In such non-programming questions the Ace editor is
often not appropriate. 

CodeRunner supports several user interfaces, which provide
an alternative view of the underlying student answer and, in the question
authoring page, the sample answer and answer preload fields.
However, the Ace editor is always used for editing the template itself, unless
turned off with the *Template uses ace* checkbox in the authoring
form.

The question author chooses the interface with the *Student answer UI* menu, in the
*User interface and attachments* section of the authoring form. The choice governs the sample
answer and answer preload fields on the authoring form itself as well as the student's answer box
in the live quiz, so **changing the menu reloads the form** — the same reload that changing the
question type performs, and for the same reason: which editor to draw is the server's decision,
taken when the page is built.

Like every other setting, the interface is inherited from the question type until you untick
*Inherit* beside it. A question type written around a particular interface — the Scratchpad UI,
say — therefore carries it to every question built on the type, which is where it belongs: an
author writing such a question should not have to know which UI to pick.

The available user interfaces are: Ace, Ace-gapfiller, Gapfiller, Graph,
Scratchpad, Table, and HTML. The latter is a general-purpose UI that
can be customised by question authors to provide almost any desired 
look-and-feel for a question.

The value of the STUDENT_ANSWER variable seen by the template is the value of the underlying
text area that the user-interface plugin is "wrapping". We refer to this as the "serialisation"
of the answer.
For example, with the Ace editor the STUDENT_ANSWER
is simply the raw program code edited by Ace, while for the Ace-gapfiller it's a JSON
list of the string values that the student entered into the gaps. For the GraphUI
is a complex JSON description of a graph.

Most UI plugins support a few configuration options via a UI parameters entry
field in the question authoring form.

All active CodeRunner user interface plugins in both the question authoring
form and the student's quiz page can be toggled off and on with a
CTRL-ALT-M keypress, alternately exposing and hiding the underlying textarea element.

The general behaviour, serialisation and UI parameters of the supported plugins
are as follows.

### Ace UI

This is the default UI interface and is the one most-commonly used for programming
questions.

#### Serialisation
The serialisation is simply the raw program-code text that the Ace editor is displaying
in syntax-coloured form.

#### UI parameters
Mostly the default configuration options will be used but a few
specialised UI parameters exist:

 1. auto_switch_light_dark. If true, this parameter allows a browser or OS
       colour-scheme preference for a dark theme to override the default Ace
       theme setting for a question. Default: false.

 1. font_size. The font-size for the Ace editor. Default: 14 px.

 1. import_from_scratchpad. True to allow the Ace editor to detect that a
       question appears to have been configured for the scratchpad UI, and
       extract the actual code from the JSON. Should not be changed from its
       default of true unless you want students to edit JSON objects with an
       'answer_code' key. Default: true.

 1. live_autocompletion. Turns on the Ace editor auto-complete function.

 1. theme. The theme to be used by the ace editor. Type CTRL + ',' within
       the Ace editor to see a list of available themes. Default: textmate.

If a user uses the CTRL + ',' option to select a theme, this theme will be used
in all Ace editor windows within that browser until changed back. However, none
of the other settings displayed by CTRL + ',' are persisted in this way.


### Ace-gapfiller UI
A UI that presents the user with an Ace editor window containing code with some
gaps in it. The user is expected to fill in the gaps.

The text to be displayed in the editor window is by default the contents of the
globalextra field in the question author form, but can alternatively be set
from the code in the first test case (see the ui_source UI parameter below).
The text will normally be most of a program but with one or more bits replaced by a
gap specifier of the form

    {[20-40]}

where the two numbers are the default field width and maximum field width
respectively. If the second number (and the preceding '-') is omitted,
the field width can expand arbitrarily.

A gap can also span multiple lines (from version 5.10.4 onwards; earlier versions
support only the single-line form above), using a specifier of the form

    {[3-8, 20-40]}

where the first pair of numbers gives the initial and maximum number of lines
in the gap and the second gives the initial and maximum width of each line, on
exactly the same "N" or "N-M" basis as the single-line form above (so, for
example, `{[3, 20]}` is a fixed-at-3-lines gap that can grow arbitrarily wide,
and `{[3-8, 20]}` is a 3-to-8-line gap of fixed 20-character lines). Whatever
literal text precedes and follows the specifier on its source line is
reproduced, unchanged, on every line the student adds to the gap. This is what
lets a multi-line gap stay indented in an indentation-sensitive language such
as Python: put the gap specifier after some leading spaces and every line the
student types into it starts with those same spaces. All lines of a given gap
share a common width, which grows and shrinks together as the student types.

For example (a case in which the source is test0):

<img src="images/31-screenshot-from-2023-08-29-16-50-18.png" />

Since the STUDENT_ANSWER with this UI is just a list of the strings the student entered into
the gaps, the answer can't be just executed as is. Instead the template code must insert
the gap strings back into the original code. See the section [The Ace Gapfiller UI](https://coderunner.org.nz/mod/page/view.php?id=568) 
at https://coderunner.org.nz for more details and examples.

#### Serialisation

The serialisation is a
JSON list of strings, which are the values entered by the student into the
gaps, or an empty string if all the gaps are left empty.

#### UI parameters

 * ui_source. This parameter specifies where to get the source text
       to be displayed in the editor (with gaps as specified above).
       The default value is "globalextra" (a field in the question authoring form)
       but the alternative is "test0".

       In the latter case, the contents of the test code field of the first
       test is used. Then, all other test cases should contain
       corresponding gap fillers and the result table will substitute the
       student's gap fillers into all tests. In this mode, you can't use the "Use as example"
       feature because the test code isn't defined until the student has
       filled in the gaps.

 * line_height. The line spacing, in pixels, used by the editor; it also
       determines the height of the answer box, in conjunction with the box's
       "rows" setting. The default value (19) is that used by the Ace editor
       normally, but a larger value, e.g. 28, produces a less cramped
       appearance.

### Gap Filler UI

This plugin is an older version of the Ace gapfiller UI and has largely been
superseded by it, now that the Ace gapfiller also supports multiline gaps.
The program is displayed as simple non-syntax-coloured text, whereas the
Ace gapfiller uses a full syntax-coloured Ace editor window.

This UI replaces the usual textarea answer box with a div
consisting of pre-formatted text supplied by the question author in either the
"globalextra" field or the testcode field of the first test case, according
to the ui parameter `ui_source` (default: globalextra).  HTML
entry or textarea elements are then inserted at
specified points. It is intended primarily for use with coding questions
where the answerbox presents the students with code that has smallish bits
missing, but it can also be used in non-coding questions.

The locations within the globalextra text at which the input elements are
to be inserted are denoted by "tags" of the form

    {[ size ]}

for an HTML input element

or

    {[ rows, columns ]}

for a textarea element

where size, rows and column are integer literals. These respectively
inject an HTML input element or a textarea element of the
specified size.

#### Serialisation

The serialisation of the answer box contents, i.e. the text that is
copied back into the textarea for submission
as the answer, is simply a list of all the field values (strings), in order.

As a special case of the serialisation, if the value list is empty, the
serialisation itself is the empty string.

#### UI parameters

 1. ui_source. As with the Ace gapfiller, this sets the source for the program
       source with the inserted gaps. It can be set to "globalextra" to take
       the HTML from the globalextra field or to "test0" to take if from the
       test code of the first test case.

 1. delimiters. A 2-element array of the strings used to open and close the gap
       description. Default ["{[", "]}"]

 1. sync_interval_secs. The time interval in seconds between calls to sync the
       UI contents back to the question answer. 0 for no such auto-syncing.


### Graph UI

The Graph UI plugin
provides simple graph-drawing capabilities to support
questions where the student is asked to draw or edit a graph. By default the
Graph UI, which was developed for Finite State Machines, draws directed graphs,
allows nodes to be marked as *Accept* states and allows incoming start edges.
For example:

<img src="images/30-selection_309.png" />

Clicking the Help button on the graph canvas displays information on how to
draw graphs.

#### Serialisation

The serialised Graph UI STUDENT_ANSWER is a JSON object with the following attributes:

 1. nodes. An array of 2-element arrays [nodelabel, is_acceptor]. The 'is_acceptor'
       value is a boolean that's true for accept state nodes in FSM graphs,
       false otherwise.

 1. edges. An array of 3-element arrays [from_node_num, to_node_num, edge_label].
       Node numbers are indices into the nodes array (0-origin).

 1. nodeGeometry. An array of 2-element arrays that are the coordinates of
       the nodes.

 1. edgeGeometry. An array of JSON objects, that define the shape of the
       in-general-circular arcs connecting two nodes. Hopefully you never need
       to understand this attribute.

#### UI Parameters

Some limited control of the Graph UI is available to the question author
via template parameters as follows:

  1. isdirected - defaults to true. Set it to false for a non-directed graph.

  1. isfsm - defaults to false. Set it to true to allow edges to enter the
graph from space, i.e., without a start node. It also allows nodes to be marked
as accept states by double clicking.

  1. noderadius - defaults to 26. The radius of nodes, in pixels.

  1. fontsize - defaults to 20. The size of the Arial font, in px.

  1. textoffset. An offset in pixels used when positioning link label text.
      Default 4.

  1. locknodepositions. True to prevent the user from moving nodes. Useful when the
answer box is preloaded with a graph that the student has to annotate by
changing node or edge labels or by adding/removing edges. Note, though that
nodes can still be added and deleted. See locknodeset. Default false.

  1. locknodelabels. True to prevent the user from editing node labels. Also
     prevents any new nodes having non-empty labels. Default false.

  1. locknodeset. True to prevent user from adding or deleting nodes or toggling
     node types to/from acceptors. Default false.

  1. lockedgepositions. True to prevent the user from dragging edges to change
     their curvature. Possibly useful if the
     answer box is preloaded with a graph that the student has to annotate by
     changing node or edge labels or by adding/removing edges. Also ensures that
     edges added by a student are straight, e.g. to draw a polygon on a set of
     given points. Note, though that edges can still be added and deleted. See lockedgeset.
     Default false.

  1. lockedgelabels. True to prevent the user from editing edge labels. Also
     prevents any new edges from having labels. Default false.

  1. lockedgeset. True to prevent the user from adding or deleting edges.
     Default false.

  1. helpmenutext - text to replace the default help menu text. Must be a
     single JSON string written on line using "\n" to separate lines in the menu.
     For example:

        {"helpmenutext": "Line1\nLine2\nLine3"}

    The default value, written here in multiple lines for readability, is:

        - Double click at a blank space to create a new node/state.
        - Double click an existing node to "mark" it e.g. as an accept state for Finite State Machines
          (FSMs). Double click again to unmark it.
        - Click and drag to move a node.
        - Alt click (or Ctrl alt click) and drag on a node to move a (sub)graph.
        - Shift click inside one node and drag to another to create a link.
        - Shift click on a blank space, drag to a node to create a start link (FSMs only).
        - Click and drag a link to alter its curve.
        - Click on a link/node to edit its text.
        - Typing _ followed by a digit makes that digit a subscript.
        - Typing \\epsilon creates an epsilon character (and similarly for \\alpha, \\beta etc).
        - Click on a link/node then press the Delete key to remove it (or function-delete on a Mac).

For example, for a non-directed non-fsm graph set the UI parameters field to

    {"isdirected": false, "isfsm": false}

Many thanks to Emily Price for the original implementation of the Graph UI.


### The Html UI

The Html UI plug-in replaces the answer box with custom HTML provided by the
question author. The HTML will usually include data entry fields such as
html input and text area elements and it is the values that the user enters
into these fields that constitutes the student answer. The HTML can
also include JavaScript in `<script>` elements.

This is a very powerful UI, that can be used to generate complex question types
like [Parson's Problems](https://coderunner.org.nz/mod/page/view.php?id=561),
although authoring such question types is not for the
faint-of-heart. 

The HTML to use in the answer area must be provided as the contents of
either the `globalextra` field  or the `prototypeextra` field (see UI parameters
below) in the question authoring form.

The CodeRunner-relevant HTML elements are required to have a name and the class
'coderunner-ui-element'. They also need to expose their value as a native
JavaScript *value* property, which is what is read (and written, when
reloading a previous answer) to get and set their values. HTML *input*,
*select* and *textarea* elements are the most commonly used and already have
a *value* property built in. A custom element (e.g. a hand-built widget) can
be made compatible simply by keeping its own `.value` property up to date;
a `value="..."` HTML *attribute* alone is not enough for anything other than
the standard form elements, since it is the live JavaScript property, not
the attribute, that is read and written.

Care must be taken when using the HTML UI to avoid using field names that conflict
with any other named HTML elements in the page. It is recommended that a prefix
of some sort, such as `crui_` (for "CodeRunner UI"), be used with all names.
(Radio buttons are an exception to this: their *name* attribute is
automatically namespaced per answer box internally, precisely to avoid the
conflict described below under "The textareaId macro" — see that section for
why this is necessary and why it doesn't apply to other element types.)

Although very powerful, and capable of implementing almost any custom user interface,
the mechanism is complex and there are several pitfalls. Caveat
emptor!

#### UI parameters

  1. enable_in_editor. By default, when editing questions the UI manages
       both the question answer and answer-preload fields. While this is
       by far the most user-friendly way to operate, it doesn't allow for the
       use of Twig in those fields, since Twig processing takes place on the
       server, not in JavaScript in the client. If you wish to use Twig you
       must set this UI parameter to false. Default: true.

  1. html_src. This parameter specifies where the HTML code comes from.
       It must be either "globalextra" to get the code from the current
       question or "prototypeextra" to get it from the question's prototype
       prototypeextra field.

  1. sync_interval_secs. This sets the time interval in seconds between
       calls to sync the UI contents serialisation back into the question
       answer. 0 for no such auto-syncing.

#### Serialisation

The STUDENT_ANSWER is a JSON object with an attribute for every name used by
CodeRunner-relevant elements
within the HTML. Since multiple HTML
elements can have the same name, the *value* of each named attribute
is a *list* of strings, not a single string. The strings are in DOM
order. Each individual value is extracted from the element's *value*
property (or, for a checkbox or radio button, the empty string when
unchecked).

As a trivial example, if the HTML supplied by the question author in the
globalextra field were simply:

    <input type="text" name="crui_input" class="coderunner-ui-element"
     placeholder="Enter the word 'floodle' here">

and the student entered 'floodle' in the text area as instructed, the serialisation
would be

    {"crui_input":["floodle"]}

When authoring a question that uses the HTML UI, the answer and answer preload
fields are by default also controlled by the UI. While this is most user-friendly presentation,
it does not allow you to include Twig code in those fields. If you need
to use Twig there, you must turn off the use of the UI within the question
editing page by setting the UI parameter `enable_in_editor` to false:

    {"enable_in_editor": false}

The underlying serialisation is then displayed as raw JSON text. In this case
editing the answer and answer preload text is difficult; the easiest approach
is to save the question, preview it, enter the right answers into
all fields, type CTRL-ALT-M to switch off the UI and expose the serialisation,
then copy that serialisation back into the author form. But this rigmarole is
only necessary when you need to use Twig within the answer or sample answer,
which is rare.

It is possible that the question author might want a dynamic answer box in
which the student can add extra fields. A simple example of this is the Table UI,
which is like a special case of the Html UI. The Table UI provides
an optional *Add rows* button, plus associated JavaScript, which allows
students to add rows to the table. The serialisation then contains more
data than can be accommodated in the fields of the original HTML. In the case of
the Table UI, where the same name is used for all cells in a table column,
the list of values for each name in the serialisation is longer than the number of
rows. In other dynamic HTML contexts, new elements with entirely new names may
have been added.

When the serialisation is reloaded back into the HTML all such leftover values
from the serialisation are assigned to the `data['leftovers']`
attribute of the outer html div, as a sub-object of the original object.
This outer div can be located as the closest ancestor matching
`div.qtype-coderunner-html-outer-div` (e.g. via the native `Element.closest()`
method, or jQuery's `.closest()` if you're using jQuery within your own
embedded script). The author-supplied HTML must include JavaScript to make
use of the 'leftovers'.

As a special case of the serialisation, if all values in the serialisation
are either empty strings or a list of empty strings, the serialisation is
itself the empty string.

#### The textareaId macro

A problem arises if the HTML supplied by the question author contains elements
with explicit *id* attributes, as might be required if there is also JavaScript
present that needs to refer to the new elements. If the review options allow
display of the question author's answer then when the student reviews their
quiz, the student answer and the author's answer will both include the new
elements, resulting in a conflict of id. Apart from being invalid HTML, this
is likely to result in wrong results when any JavaScript code referencing the
elements runs.

A workaround for this problem is to include the special macro string

    ___textareaId___

as part of any new ids. Note the capital-I and that there are THREE (3) underscores at both the
start and end of the macro string.

When the Html UI inserts the global extra
html into the question,
that macro is replaced everywhere by the actual ID of the answer box's text-area, which is
different for the student and author answers. This technique should also be used
to ensure that the names given to elements such as checkboxes, text inputs,
textareas and selects are different in the two answers, for the same reason.

Radio buttons are the one exception, and do *not* need the `___textareaId___`
macro added to their names by the author. Unlike other elements, a browser
enforces "only one checked radio button per name" *across the whole page*
(or nearest enclosing form), not just within one answer box. If the
student's own answer and a revealed sample answer both use the HTML UI with
the same radio button names, the second one inserted into the page will
silently steal the checked state from the first, even though both remain
visible — and unlike an id clash, this requires no special action by the
author to trigger, and produces no JavaScript error, so it can go unnoticed
for a long time. To prevent this, the Html UI automatically renames every
radio button's live DOM `name` attribute by prepending the answer box's
text-area id and three underscores (e.g. `id_q123:4_answer___myfieldname`).
This is unrelated to, and independent of, the author-facing
`___textareaId___` macro described above: it is applied internally to the
`name` attribute only, not to the HTML text, happens automatically with no
action required, and only ever affects radio buttons. It is also fully
transparent to the JSON serialisation, which always uses your original,
unprefixed radio names, so existing recorded answers are unaffected.

#### Including other CodeRunner UIs in an HTML UI page

Using the `___textareaId___` macro, it is also possible to embed other 
CodeRunner UI elements within the HTML page. For example, you might
want a page with two different code areas managed by Ace. Or one with a
Graph UI element in it.

To embed other UI elements in the page, you must first define a textarea
to be "wrapped" by the added UI elements. For example, if you wish to 
insert a graph UI element, you might add code like

    <textarea class="coderunner-ui-element"
    id="graph_target_name____textareaId___"
    name="graph_target" spellcheck="false" rows="18" data-params=""
    data-globalextra=""></textarea>

This element is hidden, but the graph will be drawn at this position and its
contents serialised into that textarea. The STUDENT_ANSWER variable passed to
the Twig template will be a JSON object that includes the attribute
`graph_target`, the value of which will be a singleton list containing the
serialisation of the graph.

Secondly, the CodeRunner user interface needs to get called to
manage that text area using code like:

    M.util.js_pending('qtype_coderunner/userinterfacewrapper');
    require(['qtype_coderunner/userinterfacewrapper'], function(amd) {
        amd.newUiWrapper("graph", "graph_target_name____textareaId___");
        M.util.js_complete('qtype_coderunner/userinterfacewrapper');
    });

If instead, you wish to load the Ace editor, replace the two occurrences of
the substring 'graph' in the above by the string 'ace'.

If using multiple coderunner ui elements, keep in mind that the id and name should
be unique. For more information, see
[this CodeRunner author's forum thread](https://coderunner.org.nz/mod/forum/discuss.php?d=417)
where Markus Gafner (who contributed the `___textareaId___` macro idea) shows an HtmlUI question
with an embedded GraphUI question, plus other embedded questions.

### Scratchpad UI
This UI is an extension of the Ace UI. In addition to the usual Ace code edit
window for the question answer, an optional extra "scratchpad" Ace edit window
is available. If the student opens the scratchpad, they can add code to test
their answer (or any other code they wish to run) and are presented with a *Run*
button that submits the code from the scratchpad to the Jobe server using the
CodeRunner webservice (which must be enabled for the UI to be usable). This
essentially gives them a mini-IDE for each question. Their test code is
saved alongside their answer when they submit ("Check") their question answer.

Prior to opening the scratchpad, the student sees something like the following
(where they have already written their answer):

<img src="images/33-scratchpadui1.png">

In use, the scratchpad UI looks like this:

<img src="images/33-scratchpadui2.png">

Note that the student has the choice of running the scratchpad code in isolation
or of running code consisting of their question answer followed by their
scratchpad code.

In the simplest use cases, a question author can flip between the Ace-UI
and the Scratchpad UI transparently. However, for question types like
"Java write a function", the test needs boiler-plate code that is hidden
from the student, so simply clicking the *Run* button won't behave the same
as when the *Check* button is clicked. The question author can customise the
behaviour of the scratchpad UI using the UI parameters below, but the process
can be complex, particularly for question types that might need to collect
images from the Jobe server. Some examples are given
[here](https://coderunner.org.nz/mod/quiz/view.php?id=548)
on the CodeRunner demo site.

#### Serialisation
The serialisation is a JSON object with the following attributes. The values
of all attributes are lists of strings, rather than just the strings themselves,
for compatibility with the HTML UI, where there can be multiple HTML data-entry
elements with the same name. (The original scratchpad question type at the
University of Canterbury was implemented with the HTML UI, and we wanted
compatibility with that).

  1. `answer_code`: a singleton list containing the contents of the main
       question answer box.

  1. `test_code`: a singleton list containing the contents of the scratchpad.

  1. `show_hide`: a singleton list containing either '0' or '1' depending
       on whether the scratchpad is hidden or shown respectively.

  1. `prefix_ans`: a singleton list containing either '0' or '1' depending on
       whether or not the "Prefix with ans" checkbox is checked or not.

#### UI parameters

The set of UI parameters for the scratchpad is rather complex and you probably
need to study the examples on the CodeRunner demo site (see above link) to understand
these.

  1. `scratchpad_name`. The text in the link used to open/close the scratchpad.
       Default: "scratchpad".

  1. `button_name`. The text in the Run button. Default: "Run".

  1. `prefix_name`. Prefix with answer check-box label text. Default: "Prefix with answer".

  1. `help_text`. The help text to show when a student clicks the help icon.

  1. `run_lang`. The language to use when running the code on the Jobe server.
       Default: null

  1. `wrapper_src`. The location of wrapper to be used by the run button:
       setting to 'globalextra' will use text in global extra field,
       'prototypeextra' will use the prototype extra field. The wrapper is
       code that wraps the student's scratchpad code; it can be used to
       support additional functionality like boilerplate code for initialising
       libraries, fetching images, etc. See

  1. `output_display_mode`. Control how program output is displayed on runs.
       There are three modes:

     * `text`: Display the output as text, html escaped. (default)
     * `json`: Display programs that output JSON, useful for capturing stdin
                and displaying images. (recommended).
                
        The run output (which
        must be JSON) should have the following fields:

        + `returncode`: exit code from program run.
        + `stdout`: stdout text from the program run.
        + `stderr`: error text from the program run.
        + `files`: an object containing filenames mapped to base64
                encoded images. These will be displayed below any stdout text.

            As a special case, if the returncode is set to 42, an HTML input field will be
            added after the last stdout received. When the enter key is
            pressed inside the input, the input field's value is added to stdin
            and the program is run again with this updated stdin.
            This is repeated until returncode is not set to 42. This allows
            simulation of interactive keyboard standard input within the
            run (with considerable effort - see the [demo quiz](https://coderunner.org.nz/mod/quiz/view.php?id=548)
            on the CodeRunner website).

     * `html`: Display program output as raw html inside the output area. (advanced)

        + This can be used to show images and insert other HTML.


  1. `open_delimiter`. The opening delimiter to use when inserting answer or
       Scratchpad code into the wrapper. It will replace the default value '{|'.

  1. `close_delimiter`. The closing delimiter to use when inserting answer or
       Scratchpad code into the wrapper. It will replace the default value '|}'.

  1. `params`. Parameter for the sandbox webservice (e.g. to set timelimit).

  1. `disable_scratchpad`. Disable the scratchpad, resulting in what looks to
       the student like the Ace UI. This allows question authors to turn off
       the scratchpad without overriding any of the question's settings, or
       changing the question type altogether.

  1. `invert_prefix`. Inverts meaning of prefix\_ans serialisation: '1' means
       un-ticked -- and vice versa. This can be used to swap the default state.

  1. `escape`. Escape the JSON ANSWER_CODE and
       SCRATCHPAD_CODE strings by removing the double quotes from the start and end
       and escaping all internal double quotes with backslash before insertion
       into the wrapper. Useful when inserting
       code into a string. NOTE: single quotes ' are NOT escaped.

### Table UI

The table UI plug-in replaces the usual textarea answer element with an HTML table,
into which the student must enter text data. All cells in the table are
HTML *textarea* elements. The question author can enable *Add row* and
*Delete row* buttons that allow the student to add or delete rows. The configuration
of the table is set by the following template parameters, where the first two
are required and the rest are optional.

 * `num_rows` (required): sets the (initial) number of table rows, excluding the header.
 * `num_columns` (required): sets the number of table columns.
 * `column_headers` (optional): a list of strings used for column headers. By default
   no column headers are used.
 * `row_labels` (optional): a list of strings used for row labels. By
   default no row labels are used.
 * `lines_per_cell` (optional): the initial number of rows for each of the
   table text-area cells. Default 2.
 * `column_width_percents` (optional): a list of numeric percentage widths of the different
   columns. For example, if there are two columns, and the first one is to
   occupy one-quarter of the available width, the list should be \[25, 75\].
   By default all columns have the same width.
 * `dynamic_rows` (optional): set `true` to enable the addition of *Add row*
   and *Delete row* buttons through which the student can alter the number of
   rows. The number of rows can never be less than the initial `num_rows` value.
 * `locked_cells` (optional): an array of 2-element [row, column] cell specifiers.
   The specified cells are rendered to HTML with the *disabled* attribute, so
   cannot be changed by the user. For example

       "locked_cells": [[0, 0], [1, 0]]

   to lock the leftmost column of rows 0 and 1.
   This is primarily for use in conjunction with
   an answer preload in which some cells are defined by the question author.
   The preload answer must be defined before the locked_cells template
   parameter is defined, or the question author will not be able to define
   the required values in the first place.

For example, the `python3_program_testing` question type, available in the
CodeRunner repository [samples folder](https://github.com/trampgeek/moodle-qtype_coderunner/tree/master/samples),
uses the following
UI parameter setting:

    {
        "num_rows": 3,
        "num_columns": 2,
        "column_headers": ["Test", "Result"],
        "dynamic_rows": true
    }

The table serialisation is simply a JSON array of arrays containing all the
table cells excluding the header row.

As a special case of the serialisation, if all values in the serialisation
are empty strings, the serialisation is
itself the empty string.

## The prototype manager: introduction

A question type is a prototype, and prototypes are managed in the **prototype manager**, reached
from *Site administration > Plugins > Question types > CodeRunner prototypes*, or from the
CodeRunner management page in a course. Although the prototype manager is implemented as a separate
companion plugin, it is functionally just part of CodeRunner.

A typical teacher writing CodeRunner questions may never need to interact with the prototype
manager. Prototypes 
will simply be seen as the available question-type options. However, more sophisticated
users will want to write their own customised versions of the built-in question types, or possibly 
develop completely new question types using the various different [user interfaces](#user-interface-selection).

The following sections explain the different pages ("views") that the prototype manager offers and
the functionalities it provides, followed by an explanation of how to write your own prototypes.


## The prototype manager: views

The manager several different views of the available set of prototypes, and it is worth knowing
what each is for before you start making types of your own.

### The prototype list ("library view")

*The prototype list* is the manager's home page and its library. It lists every prototype you
can see, drawn as a tree: *Site defaults* at the root, the built-ins beneath it, and your own
prototypes beneath whichever one they were built on. Each row gives the type's scope, the version
it is on, how many fields it sets, how many questions use it, how many child prototypes it has
and its one-line summary, and carries that type's actions — edit it, duplicate it, delete it, and
a link from the question count to what depends on it. Prototypes can be selected by checkbox for
export.

The following image shows the first few prototypes for a course COSC131 including the
*Site defaults* prototype (the root of the prototype hierarchy), a custom prototype *ActiveReaderPrototype*,
and three built-in prototypes. The *python3* prototype has been edited locally so the original built-in
has been renamed *python3 (stock)* and the edited version, still called *python3* is its child. This
splitting of a built-in is explained in the [built-ins section](#built-in-question-types).


<img src="images/34-prototype-list.png" width="800"
     alt="The prototype list for a course, showing Site defaults, two built-ins, a course prototype and a stock copy, with their question and child counts." />


### The prototype editor

*The prototype editor* is opened if you click a prototype's name to edit the prototype or the *New prototype* button to create a new one. The form starts with an *Identity* section that shows the type's
name, its scope, its parent, its one-line summary and its documentation. The remaining sections of the form 
are identical to those in the question authoring form except that the question-specific fields like the specification, answer and test cases are omitted.

<img src="images/34-prototype-editor.png" width="800"
     alt="The prototype editor, showing the Identity section and the first settings fieldset with its Inherit checkboxes." />

### The change history

*The change history* is a panel at the foot of the editor. It
lists every saved version of the type with when it was saved, who saved it, the commit message
they gave and which fields that version changed.
*Edit this version* reopens an earlier version so that it can be republished.

<img src="images/changehistoryscreenshot.png" width="800"
     alt="The change history of an in-house prototype, listing six versions with their dates, authors, commit messages and changed fields." />

### What depends on this prototype?

The *What depends on this prototype* page is opened if you click the blue numeric value in the *Questions* column of the prototype list. It lists the child prototypes beneath it and the counts of questions that use it, grouped
by course. Every row carries a checkbox that allows you to reparent all questions of the selected
type in a given course or set of courses.

<img src="images/34-what-depends.png" width="800"
     alt="The What depends on python3 page, listing its child prototype and the questions that use it, counted by course." />

### Questions of a given type in a given course.

Clicking one of the courses in the "What depends on this prototype" page takes you to a list of all the
questions of that type in the selected course.

<img src="images/questionsinacourse.png" width="600"
     alt="All the questions of a given type in a selected course." />

### Re-parenting questions
Selecting a subset of rows in either of the "What depends on this prototype" pages and clicking
the *Change the question type of the selected questions" walks you through choosing a
new type and reviewing what the move will change before anything happens. See
[Moving questions to another question type](#moving-questions-to-another-question-type).

## Prototype manager: concepts and functions

### Scope: who can use a type

A prototype belongs either to a **course** or to the **site**.

 * A course prototype is offered to allquestion authors in that course, and to anyone else who may
   manage CodeRunner questions in that course, i.e. who has the *coderunner:management* capability in it.
   That capability is by default given to all
   teachers and managers in the course. Question authors select the type through the question form's
   *From ... use ...* menus. 
 * A site prototype is offered to every author in every course. Only site administrators can create or
   edit site prototypes.

Names are unique within a course taken together with the site library, so a course can have its
own `python3_oop` even where another course has one too, and no course can shadow a site-wide
name with a different meaning.

### Versions, drafts and publishing

Every save of a prototype creates a new version, and questions always resolve their settings
using the version that is *current*
when the question is loaded. The editor also offers *Save as draft*, which stores
your work without changing what
questions see, and *Publish the draft* when you are ready. This allows you to work on a prototype
that live questions depend on without any of them
changing until you publish.

The version history is kept, with the commit message you gave, and an earlier version can be
opened and republished. A long history can be trimmed from the management page.

A prototype has at most one draft, and it always relates to the published version. So anything
that publishes a new version ends the draft: not only your own *Save as new version*, but also a
CodeRunner upgrade or *Reinstall built-in types* rewriting a built-in you were editing, an import
adding a version to a type you had a draft against, and the redundant-support-files script. Each
of those says which drafts it discarded, in its notification, its cron log or its output. If you
have a draft you care about, publish or copy it before importing over the same type.

A draft is not only a safe place to park unfinished work; it is also a way to test any changes
before going live with it. The bulk tester has a *Test against prototype drafts* checkbox, which resolves
every question in the test run against the unpublished draft of any type that has one.
Nothing is saved and no student sees anything: the draft stays
unpublished and only that test run uses it.

### Before you change a type: see what depends on it

Each row in the library links to *What depends on this prototype*, which lists the questions by
course and the child prototypes beneath it, with the caution that changing the prototype changes
all of them. A prototype with questions or children
cannot be deleted until they are moved, and *Site defaults* cannot be deleted at all.

### Moving questions to another question type ("reparenting")

Sooner or later you will want a set of questions to use a different type from the one they were
written on. For example, you might have written lots of Java Program questions, but you now wish
to change the compile options, or add support files to the environment, for all of them. That can
be achieved by writing your own prototype that derives from Java Program and then shifting all your
questions to that prototype. Editing the questions one at a
time is not the way; the manager moves them in bulk. 

Reparenting can be done at two levels:
  1. On all questions of a given type in one or more courses. This option is accessed via the 
    ["what depends on this prototype"](#what-depends-on-this-prototype) page. Courses you do not manage CodeRunner question types in are not offered: their questions are counted in the anonymous row and cannot be selected.
  1. On a selected subset of the questions within a particular course. This option is accessed
     via the ["Questions of a given type in a given course"](#questions-of-a-given-type-in-a-given-course)
     page.

In both cases you simply tick what you want and press **Change the question type of the selected questions**.
The next
page asks which type to move them to and then shows you what the move will do
before anything changes:

 * how many questions will move, and from what to what;
 * **what the move changes**: a table of the settings that resolve differently on the two types.
   A question that overrides one of those settings itself is unaffected, since its own value wins
   either way.

Key things to know about this move:

**Only questions that use the type directly are moved.** A question built on a *child* of the type
you are moving away from is left alone, and the page says how many it withheld. Such a question
is not "of this type" in any sense its author would recognise, and moving it would take it off the
child they deliberately chose.

**Every stored version of each question moves**, not only the current one, so no version is left
behind pointing at the old type.

**No attempt is regraded and nothing is re-run**: the marks and the test results for existing
attempts are stored with the
attempt. However, if you review a question attempt that predates the move, the settings
that affect the display of the attempt, such as the result table's columns, whether feedback
is shown at all, and the editor the answer is redisplayed, will all come from the new prototype.
And of course a regrade will switch completely to the new type.

**The preview is a warning, not a guarantee.** It can tell you which settings differ; it cannot
tell you whether the questions still pass their tests. Run the bulk tester over the moved 
uestions afterwards — which is the same advice
as for any change to a widely used type.

Once nothing depends on the old type any more, the library view will let you delete it.

### Sharing a question type between courses

A question in course A can be built on a question type belonging to course B, and while both
courses are on the same server this works exactly as you would expect: the questions resolve
through B's copy, and editing it edits them.

**Before you build a course's questions on another course's type, though, read this.** Moodle
backups do not describe cross-site dependencies. A backup
of course A carries the *definition* of every type its questions need, including B's, but it
cannot carry the fact that the definition belongs to another course on the server it came from.
The originating may not exist on the server the backup is restored to, and
even if it does there is no cross-site identity that could be used to re-establish the links.

So what a course restore does with shared prototypes depends on where it is restored to:

 * **Restoring onto the same site** — duplicating a course, or restoring one you have just
   deleted, keeps the sharing. The type is recognised as the one the backup was taken from,
   and the restored questions point at it again.
 * **Restoring onto a different site**, which includes moving a server, keeps the questions
   working but **not the sharing**. The restored course is given *its own copy* of the type. Each
   restored course that borrowed it gets a copy of its own, so three courses that shared a library
   of 24 types arrive as three courses with 24 types each, and from that moment the copies are
   separate question types that can be edited apart. A copy made that way says so: the prototype manager's library marks it *an independent copy of* whichever type it was copied from, because a later release or edit of the original will no longer reach it.

If you wish to share CodeRunner prototypes across courses and to maintain that sharing when courses are ported
to a different server you have two options.

 1. Ask a site administrator to move the shared prototypes to the site home course. Site prototypes used
 by a course *do* survive a backup and restore sequence across servers. This is the simplest solution but
 doesn't scale well if there are many shared question types and/or many courses sharing them.
 1. Manually restore the sharing after the restore has broken it. This isn't as bad an option as it may seem
 if there are not many shared prototypes. You can simply move all the questions of each type back to the
 prototype in the original source course (which of course must exist on the new server) using the [reparenting facility](#moving-questions-to-another-question-type-reparenting). This is just a few mouse clicks per shared question
 type. After doing that you can then delete the now-unwanted prototypes that were created during the restore.

### Exporting and importing prototypes

Question prototypes can be shared with colleagues in two ways: implicitly or explicitly.

 1. Implicit export/import. A question exported with Moodle's standard question export functionality
   carries the chain the question needs: the prototypes it is built on are included in
   the same file, up to but not including any built-in types. The importing site adopts the ones it already has and creates the ones it has
   not. This eliminates the common problem in CodeRunner 5 
   of importing questions and having them immediately break due to missing prototypes. However, be sure to read any diagnostic output from the importer, which will report issues such name conflicts or failures due to missing built-ins. 

 1. Explicit export/import. The prototype manager has its own export and import functions,
    which is the way to distribute a set of question types rather than the question(s) that happens
    to use them. The export file contains the full prototype chain of each prototype selected for
    export up to but not including any built-ins, except that explicit export of a built-in itself *is*
    permitted. The export file can be imported by CodeRunner 5
    (in which case it generates a flattened prototype *question*) or by CodeRunner 6 using
    the prototype manager's import option.

In the explicit case the prototype importer says what it will do before it does it. Although generally straightforward, there can be complications to resolve in the event of clashes with existing prototypes. Please read that the importer says it will do carefully before proceeding.


### Housekeeping: history and built-ins

Two further pages exist for tidying up.

**Prune prototype history.** A prototype's history grows with every save.
This page trims every prototype on which you have editing rights back to a number of recent
versions that you choose, always keeping at least the published version and any unpublished
draft. It shows exactly what would go before anything is removed. Note that it is permanent, and
that it also removes any support files held only by the versions it discards.

**Reinstall built-in types** (site administrators only). This puts back any built-in question type that has gone missing and
brings the rest up to what the current release ships — which an upgrade does anyway, so it is
there for the case where a built-in has been damaged or deleted. Local custom prototypes are not
touched, and the script does not undo a split: a built-in you have edited keeps your changes, because
those live in the prototype that kept the name while CodeRunner's stock copy is the one rewritten.
See [Built-in question types](#built-in-question-types) for how that works.

## Creating your own question types

A question type of your own is a prototype that sets only what it needs to and inherits the
rest. It is made in the prototype manager, and once made it behaves exactly as
a built-in does: authors choose it from the question type menu and override what they need.

### Two ways to make one

**From the manager**, press *New prototype*. You give it a name, a scope and a parent, and then
set only the fields that differ from the parent — everything else inherits, exactly as for a
question.

**From a question you have already got working**, which is usually easier. Set the question up,
overriding whatever it needs, then press *Make prototype from this question...*, give the new
type a name, and save. The new prototype is created in that course as a child of the prototype
the question was built on, holding exactly what the question overrides, so a question built on it
starts out behaving like this one. You can also tick *Point this question at the new prototype*,
which moves those settings up a layer: the question inherits them instead of overriding them, and
follows any later change you make to the type. Either way the question behaves as it did a moment
before.

### Documenting your question type

There are two fields that explain a prototype to the authors who will use it.

The **one-line summary** of the currently selected prototype is displayed beside its name
to help the author decide if it's the one they want.

The **Documentation** field of the currently selected prototype
is available in the *Question type details* panel. It is the manual for the question type and should explain what it does
and how to use it, including details of any template parameters.

### Prototype template parameters

It is generally best to avoid overriding the template in individual questions, because if your
requirements change you will find yourself editing every question you overrode. To reduce the
need for that, and also to reduce the proliferation of question types, use the
`template parameters` field of your prototype to give parameterised behaviour.

As an example, consider a "for-to-while" question type: it parses the student's code before
running it and rejects any submission containing a *for* statement. That is a very specific
question type — might you not also want "while-to-for" questions that disallow *while*
statements, or ones that prevent *import* statements in order to force students to write their
own implementations?

The solution is a question type with a template parameter called something like
`banned_constructs`. The template parses the student's code and prints an error message if any
of the listed constructs is found in the parse tree. An individual question then sets

        {
            "banned_constructs":["for", "while"]
        }

in its own template parameters, to ban explicit looping constructs and encourage a recursive
solution. The question's parameters are **merged** with the prototype's rather than replacing
them, so a question sets the one parameter it cares about and inherits the rest.

When a question is prepared for display and execution:

   1. Resolve the question's chain: its prototype, that prototype's parent, and so on.
   1. Merge the template parameters of every layer starting with the Site defaults (the root of the prototype chain) through to the question itself.
   1. If *TwigAll* is set, apply Twig to all fields except the template, using the merged
      template parameters as the environment for Twig.
   1. When the student submits their answer, use the merged template parameters,
   the template and the student's
      answer to construct the program to be run.
   1. Execute the program.

As an extreme example of the use of template parameters, the
[python3_scratchpad](https://github.com/trampgeek/ucquestiontypes/tree/main/python3_scratchpad)
question type used at the University of Canterbury has over 50 template parameters, to do such
things as ban specific constructs, require specific constructs, set various style-checker
parameters, limit the use of global variables, limit the number of output characters and set the
execution time limit.

## Supporting or implementing new languages

Users often assume that if they wish to write CodeRunner questions
that use a language not directly supported by the Jobe sandbox, they must
first modify the Jobe code to support the new language. That is not the case, although
the required language does of course need to be installed on the Jobe server. A much
easier, more convenient and more maintainable approach is to use a Python
question type that compiles (if necessary) and runs the student code in
a Python subprocess. Indeed, in recent years at the University of Canterbury
nearly all new question types have been scripted in Python, even those using
languages built into Jobe. For
example, the question type we now use for all question in the C programming
course is a Python3 question type that parses the student's C program and performs
lots of checks on things like function length and use of various C constructs
before compiling and running the submitted code.

The template code below shows a simple example in which a Python prototype is used to define a
new question type *c\_via\_python* that mimics the built-in *c\_program* question type but
provides more flexibility. To create the new question type using this template, proceed as follows.

 1. Open theprototype manager and press *New prototype*.
 1. Enter *c\_via\_python* as the name.
 1. Choose the scope: this course, or the site if you are an administrator and want the type
    available everywhere.
 1. Choose *python3* as the parent, so that everything you do not set — the sandbox, the
    language, the limits — is inherited from it.
 1. Replace the *Template* field with the template code below.
 1. Untick *Is combinator*.
 1. Set *Ace language* to *c*, so that students' code is edited as C even though the template
    is Python.
 1. Write a one-line summary, which authors see beside the name in the question type menu, and
    whatever documentation you want them to read in the *Question type details* panel.
 1. Save.

You should now find the new question type *c\_via\_python* appearing in the
*Question type* menu of the author edit form for a new CodeRunner
question. This new question type should behave like the built-in c\_program
question type but is more flexible; for example, it can easily be extended to perform
checks on the submitted C code prior to compilation.

The full definition of the *c\_via\_python* question type
is included in the [samples](https://github.com/trampgeek/moodle-qtype_coderunner/tree/master/samples)
folder of the CodeRunner
distribution, and can be brought in with the manager's import.

    """ The template for a question type that compiles and runs a student-submitted
        C program.
    """

    import subprocess, sys

    # Write the student code to a file prog.c
    student_answer = """{{ STUDENT_ANSWER | e('py') }}"""
    with open("prog.c", "w") as src:
        print(student_answer, file=src)

    # Compile
    {% if QUESTION.parameters.cflags is defined %}
    cflags = """{{ QUESTION.parameters.cflags | e('py') }}"""
    {% else %}
    cflags = "-std=c99 -Wall -Werror"
    {% endif %}
    return_code = subprocess.call("gcc {0} -o prog prog.c".format(cflags).split())
    if return_code != 0:
        print("** Compilation failed. Testing aborted **", file=sys.stderr)

    # If compile succeeded, run the code. Since this is a per-test template,
    # stdin is already set up for the stdin text specified in the test case,
    # so we can run the compiled program directly.
    if return_code == 0:
        try:
            output = subprocess.check_output(["./prog"], universal_newlines=True)
            print(output)
        except subprocess.CalledProcessError as e:
            if e.returncode > 0:
                # Ignore non-zero positive return codes
                if e.output:
                    print(e.output)
            else:
                # But negative return codes are signals - abort
                if e.output:
                    print(e.output, file=sys.stderr)
                if e.returncode < 0:
                    print("Task failed with signal", -e.returncode, file=sys.stderr)
                print("** Further testing aborted **", file=sys.stderr)

The above is just a general template and some languages will need additional
tweaks, e.g. to set up required environment variables. One user tells me that
he had to redirect stderr output to stdout in the call to `subprocess.check_output`
when using R, because it apparently writes some messages and warnings to
stderr while still returning a 0 ('SUCCESS') exit code. In another example,
the same user reports that Erlang requires the HOME environment variable to
be defined and set to be the current working directory.

## Multilanguage questions

By extending the above approach it is possible to write questions that can be
answered in multiple languages. Multi-language questions are enabled by setting
a question's *Ace language* field to a comma-separated
list of languages. Students are then presented with a drop-down menu which they
use to select
the language in which their answer is written. If exactly one of the languages
has an asterisk (\'\*\') appended, that language is chosen as the default language,
selected as the initial state of the drop-down menu. For example,
an Ace-language value of "C,C++,Java\*,Python3" would allow student to submit in
C, C++, Java or Python3 but the drop-down menu would initially show Java which
would be the default. If no default is specified the
initial state of the drop-down is empty and the student must choose a language.
Multilanguage questions require a special template that uses the {{ANSWER\_LANGUAGE}}
template variable to control how to execute the student code.
The {{ANSWER\_LANGUAGE}} variable is meaningfully defined only for multilanguage questions;
it is the empty string, otherwise.

The template for a multilanguage question is a generalisation of the template
shown in the previous section. It is essentially a single large case statement
of the following form (assuming the sandbox language is Python3):

    import subprocess
    import re
    student_answer = """{{ STUDENT_ANSWER | e('py') }}"""
    language = """{{ ANSWER_LANGUAGE | e('py') }}""".lower()
    if language == 'c':
        # Code to run a C program, as in the previous section
    elif language == 'python3':
        # Code to execute student_answer in Python3 directly
    elif language == 'java':
        # Code to run a Java program, modified from that in the previous section

    ... etc


For a fully working version of such a question type, see the implementation
of the built-in *multilanguage* question type. Open it in the prototype manager, where its
template can be read whether or not you may edit it, or create a question of that type and read
the inherited *Template* field in the authoring form. You can also
inspect the whole definition in XML form within the repository
file `db/builtin_PROTOTYPES.xml`. Note that the type is
a non-combinator question, i.e. it does a separate run for each test case, which
isn't efficient for sluggish languages like Java.

If the author wishes to supply a sample answer to a multilanguage question,
they must write it in the default language, if specified, or the
first of the allowed languages otherwise.

## The CodeRunner sandbox web service

CodeRunner provides an Ajax-accessible web service that allows JavaScript code
to directly run jobs on the Jobe server. (More precisely, it runs jobs
on whatever sandbox has been configured for the specified language, but
nowadays the only sandbox in production use is the Jobe sandbox).
This service was added to support the
[Ace_inline code Moodle filter plugin](https://github.com/trampgeek/ace_inline)
in order to display syntax-coloured editable code with a 'Try it!' button
in any Moodle content page, but may have other uses.

### Enabling and configuring the web service

The web service is not enabled by default, and must be enabled in the CodeRunner
settings page by by a Moodle system
administrator. There are several additional configuration options:

 1. Jobe server to use for web services. The sandbox server
    web service will use whatever sandbox is configured for the specified
    language. This is virtually always a Jobe server, and the particular
    Jobe server to use is configured via the admin interface (above).
    However, for best web service security it is better to use an alternative
    Jobe server, set by this field. Leave blank to use the default.

 2. Enable logging. By default every request made using the web service is
    logged to the Moodle event log. Only logged-in users can use the service,
    and the event records simply the name of the user and the date and time
    at which they made use of the service. It does not record which particular
    page or script initiated the request Logging can be disabled by unchecking
    this option, which will reduce the size of user-activity reports if there
    is heavy usage of the web service. Unless there is a problem with the
    size of reports, however, it is strongly recommended to leave logging enabled.

 3. Maximum hourly submission rate. If logging is enabled (above) the system
    administrator can set a per-user maximum web service submission rate. This
    is mostly a security feature to prevent abuse of the service, for example by
    JavaScripted automatic submissions. The default rate is 200 submissions
    per hour. The system denies any request that would result in exceeding
    the specified rate over the preceding hour. The feature works only if
    event logging is enabled.

 4. Maximum allowed CPU time. The maximum
    CPU time that a web service job can take is configurable by a system administrator.
    The default value of 5 seconds is sufficient for most short runs but larger
    values might be appropriate in some environments. The absolute maximum CPU
    time is set by the Jobe server configuration and is usually about 50 seconds.

### Use of the web service.

The two primary uses of the web service within CodeRunner are:

   1. The [Ace_inline code Moodle filter plugin](https://github.com/trampgeek/ace_inline).
      This is very useful in tutorial-type quizzes, providing students with simple
      "Try it!" boxes. For example, here's a screenshot from a quiz at the University of
      Canterbury introducing Python *for* loops to students who have already learnt *while* loops.
      Students can run the code directly in the web page, edit it, rerun, etc.

      <img src="images/3-screenshot-from-2025-09-02-16-26-30.png" width="700" />

      See the 
      [demo page for the Ace in line filter ](https://coderunner.org.nz/mod/page/view.php?id=545)
      for more examples.

   1. The [Scratchpad UI](https://trampgeek.github.io/moodle-qtype_coderunner#scratchpad-ui) uses the service to run code in the scratchpad.

However, the service can be used from JavaScript directly
embedded in a page using an HTML editor. For example:

    <h3>A simple demo of the CodeRunner sandbox web service.</h3>
    <textarea id="code" rows="4" cols="40"></textarea>
    <br>
    <button type="button" id="mybutton">Run me!</button>

    <script>
        var button = document.getElementById('mybutton');
        var text = document.getElementById('code');
        button.onclick = function() {
            require(['core/ajax'], function(ajax) {
                ajax.call([{
                    methodname: 'qtype_coderunner_run_in_sandbox',
                    args: {
                        contextid: M.cfg.contextid, // Moodle context ID
                        sourcecode: text.value,
                        language: "python3"
                    },
                    done: function(responseJson) {
                        var response = JSON.parse(responseJson);
                        if (response.error !== 0 || response.result !== 15) {
                            alert("Oops: " + responseJson);
                        } else {
                            alert("Output was: '" + response.output + "'");
                        }
                    },
                    fail: function(error) {
                        alert(error.message);
                    }
                }]);
            });
        }
    </script>


The *response* object is an object with at least an attribute 'error'. This is one of the
values 0 through 9 (OK to SERVER_OVERLOAD) as defined in the CodeRunner source
file [sandbox.php](https://github.com/trampgeek/moodle-qtype_coderunner/blob/master/classes/sandbox.php).
Any value other than 0 is a sandbox error of some sort,
meaning the run did not take place.

If error is 0 (OK), the job did get run on the sandbox server and the returned
object then has additional attributes
`result`, `output`, `stderr`, `signal` and `cmpinfo` as follows:

 * `result`: one of the result constants defined in *sandbox.php*. The hoped-for
   value is 15 ('RESULT_SUCCESS'). Other common values are 11
   ('RESULT_COMPILATION_ERROR), 12 ('RESULT_RUNTIME_ERROR') and 13 ('RESULT_TIME_LIMIT').
   Other outcomes are more serious (and much more rare) and can be classified as, say,
   'Unexpected sandbox error'.

 * `output`: the stdout from the run

 * `stderr`: the stderr output from the run (generally a non-empty string is taken as a runtime error)

 * `signal`: one of the standard Linux signal values (but often not used)

 * `cmpinfo`: the output from the compilation run (usually empty unless the result
   code is for a compilation error).

If error is anything other than OK, the returned object may optionally
include an error message in the stderr field.

Other arguments to the ajax webservice call are:

 * `stdin`, which provides a fixed string for the code to read as standard input.

 * `files`, which is a JSON-encoded object that provides a map from a so-called 'filename'
   (the attribute name) to 'file contents' (the attribute value). Each attribute
   of the files object is used to create a file in the working directory on
   the Jobe server.

 * `params`, which is a JSON-encoded object that defines parameters to the
   jobe sandbox. For example the following string value would set the maximum
   runtime on the sandbox to 10 seconds (although constrained
   by the system administrator's setting of the maximum allowed CPU time):

       {"cputime": 10}

## Administrator scripts

There are several CodeRunner-related utility scripts available
 via the CodeRunner management page: 

`<moodle_home>/public/question/type/coderunner/management.php`.

Teachers are able to run the scripts
only within courses they can normally access; they must be logged into such
a course before attempting to run the scripts.

The scripts are:

 1. *question browser*
    This script displays a list of all question banks and categories accessible to the
    currently logged in user.
    Each course/bank/category is displayed as a clickable link which takes the
    user to an interactive browser that displays all the CodeRunner questions in
    the given context. Questions can be filtered to select only those which match
    a given text string or regular expression either anywhere in the question or
    in a selected field (question text, answer, tags, etc). Questions can be
    sorted by name or category. Buttons allow expanding out the question text or
    its answer, or linking to the actual question in the question bank or a 
    preview of it. The selected subset of questions can be exported in a
    custom compressed form as JSON or CSV.

 1. *bulk tester*
    This script displays a list of all question banks and categories accessible to the
    user who is currently logged into Moodle on the machine running the script.
    Each course/bank/category is displayed as a clickable link that then runs a script that
    tests the sample answers on all questions in that category, reporting
    all successes and failures.

    It also offers a *Test against prototype drafts* checkbox, which answers the question an
    author editing a widely used question type actually has: *if I published the draft I am
    working on, would these questions still pass?* See
    [Versions, drafts and publishing](#versions-drafts-and-publishing).

 1. *CodeRunner prototypes*
    The prototype manager: the library of question types, where they are created, edited and
    versioned, and where each one's page says what depends on it. See
    [Creating your own question types](#creating-your-own-question-types).

 1. *Prototype health check*
    For a chosen course, or for every course you can manage, this lists the questions whose
    prototype is missing or ambiguous, together with the prototype questions left over from
    CodeRunner 5 that still need attention — duplicated and shadowed names, clashing template
    parameters, and global *extra* data that no longer has anywhere to go. On a site that has
    not yet upgraded to CodeRunner 6 it is a preview: it says what the migration will and will
    not be able to convert. Run it before upgrading, and again afterwards.

 1. *Clean up CodeRunner 5 prototype questions*
    Available to administrators on a site upgraded from CodeRunner 5. The upgrade converts each
    old prototype question into a prototype in the manager and leaves the question itself in
    place, doing nothing; this deletes those leftovers once you are satisfied the conversion is
    right. It reports what it will delete before deleting anything.

 1. *Trim prototype version history*
    Each save of a prototype keeps a version. This discards all but the most recent few, for a
    course or for the whole site.

 1. *Runs-cache purger*
    To avoid rerunning the same job multiple times, CodeRunner maintains a cache of
    recent runs. This script purges that cache for a given course or context. It should
    be run after any upgrade to the Jobe server that could alter run results.

 1. *Delete old question versions*
    This script - available only to Moodle administrators - cleans up bloated question banks
    by deleting old question versions. It keeps
    only the most recent version of each question, plus any additional versions explicitly 
    in use by quizzes. It works for all question types.
    ** WARNING ** Since this script directly updates the database, it is potentially dangerous.
    It is not recommended for use on production servers but only when a course is being cloned
    onto a new server. Certainly full backups should be taken before running this script.

 1. *Download quiz attempts*
    This script lists the quizzes of the course you choose that have at least one
    finished attempt, and
    allows you to download a spreadsheet of all submissions to a selected quiz
    by all students. Only courses in which you have the `moodle/grade:viewall`
    capability are offered. The downloaded spreadsheet is suitable for off-line analysis,
    and includes information not available in the exported Moodle responses
    file, such as all intermediate submissions and prechecks and the time of
    each such action.

    The download can be in csv, ods or Excel format. The exported
    Excel spreadsheet can then be opened in Excel or Open Office and saved as
    csv.

    A second management entry, *Download Quiz Attempts (Anonymized)*, does the same
    thing except that the student's first name, last name and email are replaced by
    a single hashed email column. It is intended for research use subject to ethics
    approval.

    The download format is complicated and requires a good understanding of
    Moodle's database scheme. The tables the download draws on are `quiz_attempts`,
    `question_attempts`, `question_attempt_steps` and `question_attempt_step_data`;
    they are defined in `mod/quiz/db/install.xml` and `lib/db/install.xml`,
    and Marcus Green's
    [Moodle database schema browser](https://www.examulator.com/er/output/index.html)
    is a more readable view of the same thing. Each student action, such as an
    answer submission, yields
    several near-identical spreadsheet rows, one per (name, value) pair recorded
    for that step; which pairs appear depends on the question type and on the
    action. To restrict the volume of data, names beginning with an underscore, or
    with a hyphen then an underscore, are excluded - except for `-_rawfraction`
    and `_testoutcome`, which are kept.

    Rather than make sense of all that yourself, use the file
    `quizsubmissions.py`, included in the git repository, which defines Python classes
    giving a more convenient view of the data. The statements

        from quizsubmissions import QuizSubmissions
        submission_data = QuizSubmissions(csvfilename)

    import the exported spreadsheet and gives easy access to data about any
    particular student and their activities in the quiz.

    For example

        submission_data['rjl83'].submissions[2].get_answer()

    returns the final answer submitted by student `rjl83` to question 2.

    Lots of other information, such as the student's name, all intermediate
    submissions and prechecks and their times etc is available.
    See `quizsubmissions.py` for  more information.

    **Note** the script requires large amounts of memory and you may find it
    fails with large classes. Increasing the *memory_limit* setting in *php.ini*
    may solve the problem if you have administrative rights on the server to
    change this.


## A note on accessibility

To assist the use of screen readers for visually impaired students,
text area inputs now have two modes:

* When keyboard focus first enters them via Tab or Shift+TAB, they are
  in 'non-capturing' mode, and pressing TAB or Shift+TAB moves to the
  next or previous form control.

* After you start typing, or if focus enters by way of a click, they go
  into Tab-capturing mode, and then pressing Tab indents.

* CTRL+M switches modes (as recommended by
  https://www.w3.org/TR/wai-aria-practices/#richtext).

* Esc always switches to non-capturing mode.

## Additional resources

The following CodeRunner-related resources might be of interest to teachers and developers.

 * [The Ace inline filter](https://moodle.org/plugins/filter_ace_inline). This Moodle filter
   allows teachers to insert "Try it!" boxes into most Moodle pages. These contain code
   that students can run and experiment with directly in the web page. The code is executed using
   CodeRunner's sandbox web service.

 * [University of Canterbury question types](https://github.com/trampgeek/ucquestiontypes). This is a
   repository of custom question types used in introductory programming at the University of Canterbury
   in their introductory programming courses. It includes the *python3_scratchpad* question type,
   used in over 2000 questions, which includes template parameters for style checking (via the ruff
   style checker), banning or
   requiring certain Python constructs, and using the provided sample answer for tests rather than
   explicitly providing each expected output.

 * [A Claude code skill for question generation](https://github.com/danielcregg/moodle-coderunner). This
   skill allows Claude code users to generate CodeRunner questions. It is essentially a structured prompt
   with all the CodeRunner XML formatting rules, test case patterns, and best practices baked in. It generates
   an xml file that can be imported into a question bank with an answer preload, model solution, visible
   and hidden test cases. It supports java_class, java_program, java_method, python3, and others.


## APPENDIX 1: How questions get marked

CodeRunner is a rather complex system and, being web based, is driven by
user-events. In this Appendix we attempt to describe the effective
behaviour using pseudocode algorithms with Python syntax highlighting.

An understanding of the Twig template engine is assumed in what follows.
See [the Twig documentation](https://twig.symfony.com/) if you are not
familiar with Twig. CodeRunner uses standard Twig, except for the addition
of a [set_random_seed](https://github.com/trampgeek/moodle-qtype_coderunner#randomising-per-student-rather-than-per-question-attempt]
function and some [extra escapers](https://github.com/trampgeek/moodle-qtype_coderunner#twig-escapers).

### When a question is first instantiated.

When a student starts a quiz, an instance of each question in the quiz has
to be created. It's at that point that any environmental context, such as
the student's name, plus any randomisation, gets established. To ensure that
any randomisation done by the template remains locked in to all subsequent
views and attempts of the question within this quiz by the current student, a
new random number seed is generated and stored in the question at this stage.
That seed
is used for all subsequent randomisation except that the question
author can explicitly call the *set_random_seed* function to use a different
seed, such as the student's ID number.

The question's prototype chain is *not* resolved here. It is resolved when the
question is loaded from the database, and the resolved settings, together with
the list of layers the chain is made of, are recorded in the question so that
everything below can read them without further database access. By the time an
attempt starts, the chain is already present. Note that the chain includes the
question's own layer as its last member: a question that inherits nothing still
has a chain, of one layer.

The process of initialising a question ready for display can be described
by the following pseudocode for the (hypothetical) function `create_question_instance`, 

```python
def process_template_params(layer):
    """Support function - applies the template parameter preprocessor,
       if there is one, to one layer's own template parameters.
    """
    if layer.preprocessor == 'twig':
        set_twig_environment(layer.random_seed, layer.student)
        return twig_expand(layer.template_params)
    elif layer.language is not None:
        return run_jobe_program(layer.preprocessor,
           layer.seed, layer.student, layer.template_params)


def merged_parameters(question):
    """Support function - the template parameters of every layer of the
       prototype chain, merged, with the nearer layer winning. The question's
       own layer is the last member of the chain, so its parameters win over
       everything it inherits.

       The result is cached in the attempt's step data under a signature
       covering every layer's raw parameters and language plus the chain's
       layer labels, so a later page load re-evaluates only if something in
       the chain has changed. Inserting a prototype that contributes no
       parameters of its own still counts as a change.
    """
    if signature_saved_in_step(question) == parameter_layers_signature(question):
        return saved_parameters_from_step(question)
    parameters = {}
    for layer in question.chain:    # Root layer first
        parameters = merge_json(parameters, process_template_params(layer))
    save_parameters_in_step(question, parameters)
    return parameters


def create_question_instance(question):
    """ Initialise a question for display"""

    # Set up the environment. The prototype chain is already resolved; see above.
    question.student = get_current_moodle_user_info()
    question.quiz = get_current_quiz_info()
    question.random_seed = make_new_random_seed()

    question.parameters = merged_parameters(question)

    if question.twigall:
        # Twig expand the question text, general feedback, sample answer,
        # answer preload, global extra, prototype extra, penalty regime and UI
        # parameters, plus the testcode, stdin, expected and extra fields of
        # every test case. The just-computed template parameters provide (most
        # of) the twig environment.
        set_twig_environment(question.random_seed,
            question.student, question.quiz, question.parameters)
        for each twiggable attribute of question:
            question.attribute = twig_expand(question.attribute)
    save_question_instance(question)
```

At that point the question can be displayed to the student. Note, though, 
that the template itself has not been Twig-expanded. That doesn't happen
until the student submits their answer.

### Grading a submission

When the user clicks the *Check* button (or *Precheck* if turned on), the
current answer is graded. The "current answer" comprises:

1. The code in the answer box or, more generally, the serialised text returned
   by the selected UI (user interface) plug-in. For coding questions, the
   UI is usually the Ace code-editor so the serialised text is just the raw
   code without syntax colouring. Other UIs (e.g. GraphUI, TableUI, GapFillerUI)
   have their own unique serialisations; see the
   [UI plug-in documentation](#user-interface-selection) for
   details.

1. The set of student-supplied attached files, if attachments are enabled.

The grading process involves expanding the question template, executing the
code and grading the result. However, the process is complicated by:

   * whether the question uses a so-called "combinator" or not (i.e.
     whether it attempts to combine all test-cases into a single run),
   * whether the question requires that different standard input be set for each test case,
   * whether it's a precheck or a full check and
   * what grading method has been selected (Exact Match, Near Exact Match,
     Regular Expression, or Template Grader).

Another complication relates to the environment in which the question's template
gets expanded by Twig, i.e. the set of "template parameters". In legacy code
the template refers to the question's template parameters using a notation like

    {{ QUESTION.parameters.sometemplateparam }}

but there is now a checkbox called 'Hoist template parameters', defaulting to true,
which adds the template parameters directly to the Twig environment, allowing
the question author to refer directly to

    {{ sometemplateparam }}

In the following pseudocode, we assume Hoist template parameters is true. We also
disregard nearly all error conditions except a failed combinator run. 

Although CodeRunner is set up to use a variety of different sandboxes, in
recent years only the Jobe sandbox has been supported, so we will generally disregard
all other sandboxes. However, it sometimes helps to remember that CodeRunner
could in principle use different sandboxes, and that not all sandboxes might
provide the same functionality as Jobe e.g., setting of maximum
memory or maximum runtime.

```python
def grade_response(question, student_answer, attachments, is_precheck):
    # Grade the current submission and return a table of test results
    if this step already holds a test outcome recorded with the same
            is_precheck setting:
        return that outcome      # Not just a cache: it is also what renders
                                 # the result table on a page reload.

    # Which tests are run depends both on whether this is a precheck run and
    # on the question's precheck *setting* (Disable, Empty, Examples, Selected
    # or All).
    test_cases = select_subset_of_tests(question.testcases,
                                        is_precheck, question.precheck)

    # The special template parameters are set up for both the combinator and
    # the one-test-at-a-time path below, since each needs them.
    run_params = dict(question.parameters)
    run_params['STUDENT_ANSWER'] = student_answer
    run_params['IS_PRECHECK'] = is_precheck
    run_params['ANSWER_LANGUAGE'] = answer_language  # Multilanguage questions
    run_params['ATTACHMENTS'] = attached_filenames

    run_results = None
    if question.is_combinator and (template grader is being used or
        question.allow_multiple_stdins or all stdins are empty strings):
        run_results = run_combinator(question, run_params)
    if run_results is None:
        run_results = []
        for each test in test_cases:
            run_results.append(run_single_testcase(question, run_params, test))
    return run_results
```

Two different caches are involved, and only the first is shown above. The
outcome of grading a submission is stored with the attempt step, so revisiting
a graded step costs nothing. Separately, and only if the administrator has
enabled it, the sandbox keeps a cache of *runs*, keyed on the program, its
language, the standard input, the files (by content hash), the sandbox
parameters and the Jobe server, so two students submitting identical code are
not run twice; that is the cache the
[Runs-cache purger](#administrator-scripts) empties. Including the server in
the key means that changing the Jobe server setting effectively flushes it. The second cache is why the
test case `id` and `questionid` fields are stripped before a combinator run:
question versioning changes the `questionid` on every save, which would
otherwise make every cache entry a miss.

The algorithms used in `run_combinator` and `run_single_testcase` are

```python
def run_combinator(question, run_params):
    run_params['TESTCASES'] = question.test_cases
    program_to_run = twig_expand(question.template, run_params)
    run_result = run_job_on_jobe(program_to_run, question.run_language)

    if run_result.error is not OK:
        # The sandbox itself failed - unreachable, overloaded, and so on.
        # Reported as a sandbox error; the tests are *not* retried singly.
        test_results = sandbox_error_outcome(run_result)
    elif question.grader is 'template':
        test_results = extract_mark_and_result_table_etc(run_result)
    elif run_result.result is COMPILATION_ERROR:
        # Reported as a syntax error, and again not retried singly.
        test_results = syntax_error_outcome(run_result.cmpinfo)
    elif run_result.result is SUCCESS:
        individual_tests = split_with_testsplitter(run_result.output)
        if len(individual_tests) == len(question.test_cases):
            test_results = grade_all_tests(individual_tests)
        else:
            # The template's output did not split into one chunk per test,
            # which is a fault in the template rather than in the answer. A
            # "broken combinator" error, not retried singly either.
            test_results = broken_combinator_outcome()
    else:
        # Everything else - a runtime error, a timeout, a memory limit, an
        # illegal syscall. Only here does the caller fall back to running the
        # tests one at a time, which is how a single misbehaving test case is
        # isolated from the rest.
        test_results = None
```

```python
def run_single_testcase(question, run_params, test):
    run_params['TEST'] = test
    program_to_run = twig_expand(question.template, run_params)
    run_result = run_job_on_jobe(program_to_run, question.run_language) 
    return grade_test(run_result) 
```

In both, `twig_expand` adds three more things to the environment before
expanding: `QUESTION`, `STUDENT` and `QUIZ`. `QUESTION` is **not** the question
object itself but a sanitised copy of it, carrying only the fields documented in
this guide, and with its `parameters` and `uiparameters` being the merged values
for the whole prototype chain rather than the question's own.


## APPENDIX 2: How programming quizzes should work

Historical notes and a diatribe on the use of Adaptive Mode questions ...

The original pycode was inspired by [CodingBat](http://codingbat.com), a site where
students submit Python or Java code that implements a simple function or
method, e.g. a function that returns twice the square of its parameter plus 1.
The student code is executed with a series of tests cases and results are
displayed immediately after submission in a simple tabular form showing each
test case, expected answer
and actual answer. Rows where the answer computed by the student's code
is correct receive a large green tick; incorrect rows
receive a large red cross. The code is deemed correct only if all tests
are ticked. If code is incorrect, students can simply correct it and resubmit.

*CodingBat* proves extraordinarily effective as a student training site. Even
experienced programmers receive pleasure from the column of green ticks and
all students are highly motivated to fix their code and retry if it fails one or more
tests. Some key attributes of this success, to be incorporated into *pycode*,
were:

1. Instant feedback. The student pastes their code into the site, clicks
*submit*, and almost immediately receives back their results.

1. All-or-nothing correctness. If the student's code fails any test, it is
wrong. Essentially (thinking in a quiz context) it earns zero marks. Code
has to pass *all* tests to be deemed mark-worthy.

1. Simplicity. The question statement should be simple. The solution should
also be reasonably simple. The display of results is simple and the student
knows immediately what test cases failed. There are no complex regular-expression
failures for the students to puzzle over nor uncertainties over what the
test data was.

1. Rewarding green ticks. As noted above, the colour and display of a correct
results table is highly satisfying and a strong motivation to succeed.

The first two of these requirements are particularly critical. While they can
be accommodated within Moodle by using an *adaptive* quiz behaviour
in conjunction with an all-or-nothing marking scheme, they are not
how many people view a Moodle quiz. Quizzes are
commonly marked only after submission of all questions, and there is usually
a perception that part marks will be awarded for "partially correct" answers.
However, awarding marks to a piece of code according to how many test cases
it passes can give almost meaningless results. For example, a function that
always just returns 0, or the empty list or equivalent, will usually pass several
of the tests, but surely it shouldn't be given *any* marks? Seriously flawed
code, for example a string tokenizing function that works only with alphabetic
data, may get well over half marks if the question-setter was not expecting
such flaws.

Accordingly, CodeRunner questions always use Moodle's adaptive behaviour,
regardless of the behaviour set for the quiz in which the questions are being
run. Students can check their code for correctness as soon as it has been
entered and, if their answer is wrong, can resubmit, usually for a
small penalty. The mark obtained in a
programming-style quiz is thus determined primarily by how many of the problems the
student can solve in the given time, and secondarily by how many submissions the student
needs to make on each question.
