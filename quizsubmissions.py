"""A set of classes to deal with the downloaded CSV file from the new downloadquizattempts
   script in CodeRunner.

   To use, just create a QuizSubmissions(csvfilename) object. Subscripting this
   with a username or an email gives a QuizAttempt object for the specified
   student. For example

   >>> submissions = QuizSubmissions('lab4download.csv')
   >>> submissions['zba25']   # Get the QuizAttempt for zba25@uclive.ac.nz

   A quiz may allow a student more than one attempt, so subscripting gives the
   *last* attempt the student made, which is the whole story for a quiz that
   allows only one. Every attempt is available as a list, oldest first:

   >>> submissions.attempts('zba25')       # [QuizAttempt, QuizAttempt, ...]
   >>> submissions.all_attempts()          # (email, QuizAttempt) for every attempt

   The singular forms all mean "that student's last attempt": subscripting,
   items() and values(). len() and iteration are over students, not attempts.

   A QuizAttempt object contains information about the user, when the
   quiz was started, when it was finished and the mark obtained. It also
   contains a list of the submissions made for each question in the form of
   a dictionary mapping from question number to a QuestionAttempt object.

   A QuestionAttempt object contains the name of the question, the quiz slot,
   the mark obtained and a list of all the submissions and actions of the
   student in obtaining that mark in the form of a list of QuestionAttemptStep
   objects. A QuestionAttempt object provides a get_answer() method to obtain
   the last answer submitted by the student (default), or any of the earlier ones
   (if a specific one is requested).

   A QuestionAttemptStep object contains a time stamp, the action of the
   student ('precheck', 'submit', 'finish', 'tryagain') and the answer
   submitted by the student. A step may instead record a teacher's manual
   grade, in which case its action is 'manualgrade', manual_grade is True and
   comment and manual_mark hold what the teacher gave.

   The anonymised download, from *Download Quiz Attempts (Anonymized)*, is read
   as well: it identifies a student by a hash of their email instead of by name
   and email, so that hash is the subscript key, firstname and lastname are
   empty, and the anonymised attribute of the QuizSubmissions is True.

   Warnings about the data are printed unless show_warnings=False, each distinct
   one only once however often it recurs; warnings() returns them with counts.


   @author Richard Lobb
   @version 27 December 2026
"""
import collections
import csv
from collections import defaultdict
from datetime import datetime

TOLERANCE = 0.01  # Floating point error in fraction tolerated for equality


class QuestionAttemptStep:
    """Wraps a single attempt step on a quiz.

       A step's rows are the question_attempt_step_data rows sharing one
       attemptstepid. Names beginning with '-' are Moodle's *behaviour*
       variables and are the only ones this class interprets; everything else
       is question-type data and goes into self.attributes verbatim.
    """

    # The behaviour variables that record what the student did. Exactly one of
    # these is expected per step: '-submit' is Check, '-precheck' is
    # CodeRunner's Precheck, '-finish' is the attempt being finished, and
    # '-tryagain' is the interactive behaviour's Try again.
    STUDENT_ACTIONS = frozenset(['submit', 'precheck', 'finish', 'tryagain'])

    # The behaviour variables a *manual grade* writes, which is a teacher
    # action rather than a student one. question_attempt::manual_grade() writes
    # '-comment' and '-commentformat' always, plus '-mark' and '-maxmark' when
    # a mark is given - all four into a single step. Read as student actions
    # they looked like four concurrent ones, and the pairwise check below then
    # reported three warnings for every manual grade, which is why a handful of
    # them filled the console.
    MANUAL_GRADE_VARS = frozenset(['comment', 'commentformat', 'mark', 'maxmark'])

    def __init__(self, rows):  #time, action=None, fraction=0, answer=None):
        """Initialise given all the relevant attemptstepid rows from the database"""
        assert len(rows), "Empty row list passed to QuestionAttemptStep constructor"
        self.time = int(rows[0]['timestamp'])  # Unix timestamp
        self.state = rows[0]['state']
        self.rawfraction = None
        self.action = None
        self.answer = None
        self.manual_grade = False  # True if a teacher graded this step by hand
        self.comment = None        # The teacher's comment, if they left one
        self.manual_mark = None    # The mark the teacher gave, if any
        self.attributes = {}  # Other attributes from the database we don't handle
        try:
            self.fraction = float(rows[0]['fraction'])
        except ValueError:
            self.fraction = 0

        ignore_one_answer = False
        for row in rows:
            name = row['qasdname']
            if name == '-_rawfraction':
                self.rawfraction = row['value']
            elif name.startswith('-'):
                var = name[1:]
                if var in self.MANUAL_GRADE_VARS:
                    self.manual_grade = True
                    if var == 'comment':
                        self.comment = row['value']
                    elif var == 'mark':
                        try:
                            self.manual_mark = float(row['value'])
                        except (TypeError, ValueError):
                            self.manual_mark = None
                    self.attributes[name] = row['value']
                elif var in self.STUDENT_ACTIONS:
                    if self.action is None:
                        self.action = var
                    elif set([self.action, var]) == set(['precheck', 'submit']):
                        # A genuine oddity, and the one seen in the wild: the
                        # step carries both, so the answer appears twice.
                        self.action = 'precheck'
                        ignore_one_answer = True
                        QuizSubmissions.warn(
                            "*** Warning: quiz attempt step had both precheck and submit actions")
                    else:
                        QuizSubmissions.warn(
                            '*** Warning: actions {} and {} occurred concurrently?!'.format(
                                var, self.action))
                else:
                    # A behaviour variable this module does not know. Worth
                    # saying, because it means the data holds something the
                    # reader's model of it does not cover - another question
                    # behaviour, most likely.
                    QuizSubmissions.warn(
                        "*** Warning: unrecognised behaviour variable {!r}; "
                        "treated as an attribute".format(name))
                    self.attributes[name] = row['value']
            elif name == 'answer':
                if self.answer is None:
                    self.answer = row['value']
                elif ignore_one_answer:
                    # The duplicate the precheck-and-submit step carries. One
                    # only: a third answer is still concatenated.
                    ignore_one_answer = False
                else:
                    self.answer += ', ' + row['value']  # Concatenate answers
            else:
                self.attributes[name] = row['value']

        # A step that only records a teacher's grading is reported as such,
        # rather than as a step with no action at all.
        if self.action is None and self.manual_grade:
            self.action = 'manualgrade'

    @staticmethod
    def format_time(timestamp):
        """Return a date and time in the form 2017/06/24 11:44 from a Unix
           timestamp
        """
        dt = datetime.fromtimestamp(timestamp)
        return dt.strftime('%Y/%m/%d %H:%M')


    def __repr__(self):
        return "QuestionAttemptStep({!r}, {!r}, {:.3f})".format(
            self.format_time(self.time), self.action, self.fraction)



class QuestionAttempt:
    """Wraps a student's attempt on a question in a quiz - all submissions,
       times, marks, etc.

    """
    def __init__(self, qnum, slot, rows):
        """Initialise given the the question number, its slot and the set
           of rows from the download pertaining to that question
        """
        assert len(rows), "Empty row list passed for QuestionAttempt for question {}".format(qnum)
        assert int(rows[0]['slot']) == slot, "Wrong slot number in row passed to QuestionAttempt"
        self.qnum = qnum
        self.slot = slot
        self.name = rows[0]['qname']
        self.question = rows[0].get('questionsummary', '')
        self.mark_out_of = float(rows[0]['mark'])
        self.fraction = 0
        self.steps = []  # A time-ordered list of student actions/steps on this question

        # Sort rows into bins for each attemptstepid
        steps = defaultdict(list)
        for row in rows:
            steps[int(row['attemptstepid'])].append(row)

        # Build step from each set of pertinent rows
        for stepid, rows in sorted(steps.items()):
            self.steps.append(QuestionAttemptStep(rows))

        self.fraction = self.steps[-1].fraction


    @property
    def mark(self):
        assert self.fraction is not None and self.mark_out_of is not None
        return self.fraction * self.mark_out_of


    def get_answer(self, index=-1):
        """Return the final answer the student gave (if index not given) or
           the indexth answer otherwise
        """
        if index >= 0:
            return self.steps[index].answer
        else:  # Work backwards through the steps looking for an answer
            index = len(self.steps) - 1
            while index >= 0 and self.steps[index].answer is None:
                index -= 1
            return self.steps[index].answer if index >= 0 else None


    def get_first_right_answer(self, mark_threshold=1-TOLERANCE):
        """Return the first QuestionAttemptStep that earned the specified
           mark threshold (a fraction in the range [0, 1]) or None if no
           such attempt step occurred.
        """
        for step in self.steps:
            if step.fraction >= mark_threshold:
                return step
        return None



    def __repr__(self):
        return "QuestionAttempt({}, {!r}, {:.2f}/{:.2f}, {})".format(
            self.qnum, self.name, self.mark, self.mark_out_of, self.steps)



class QuizAttempt:
    """Wraps the information about a student's attempt on a quiz.
       email is just an email address, starttime and endtime are the Unix
       timestamps at which the student started and ended the quiz, totalmark
       is the sum of the individual question marks and submissions is a dictionary
       mapping from question number to QuestionAttempt objects.
    """
    def __init__(self, email, rows, slot2qnum_map):
        assert len(rows), "Empty rows for student {}?!".format(email)
        #print("Loading", email)
        self.email = email
        # Absent from an anonymised download, which carries only a hashed
        # email, so these are empty rather than missing in that case.
        self.firstname = rows[0].get('firstname', '')
        self.lastname = rows[0].get('lastname', '')
        self.starttime = int(rows[0]['timestart'])
        self.endtime = int(rows[0]['timefinish'])
        self.totalmark = 0
        self.maxmark = 0
        self.submissions = {}

        # Sort rows by question number
        question_rows = defaultdict(list)
        for row in rows:
            slot = int(row['slot'])
            question_rows[slot].append(row)

        # Build question attempts
        for slot, rows in question_rows.items():
            qnum = slot2qnum_map[slot]
            qa = QuestionAttempt(qnum, slot, rows)
            self.submissions[qnum] = qa
            self.maxmark += qa.mark_out_of
            self.totalmark += qa.mark



    def get_question_attempt(self, qnum):
        """Return the QuestionAttempt object for the given qnum or None if no submission found."""
        return self.submissions.get(qnum, None)


    def __repr__(self):
        return "QuizAttempt({!r} ({} {}), {!r}, {!r}, {:.2f}/{:.2f}, {})".format(
            self.email, self.firstname, self.lastname,
            QuestionAttemptStep.format_time(self.starttime),
            QuestionAttemptStep.format_time(self.endtime),
            self.totalmark, self.maxmark, self.submissions)



class QuizSubmissions:
    """A class that reads a download file of all quiz submission data.
       An object of this class behaves like a dictionary mapping from
       email to a QuizAttempt object - the student's last attempt, where the
       quiz allowed more than one. The attribute quiz_attempts maps each email
       to the list of all that student's attempts, oldest first.
    """
    SHOW_WARNINGS = True

    # Every warning raised while reading the current file, and how many times.
    # Each distinct message is printed once: the warnings that matter are
    # properties of the data, so the thousandth copy says nothing the first did
    # not, and printing them all is what made a handful of manual grades look
    # like a catastrophe.
    WARNINGS = collections.Counter()

    @staticmethod
    def warn(message):
        """Print a warning message, once, if SHOW_WARNINGS is true"""
        first = message not in QuizSubmissions.WARNINGS
        QuizSubmissions.WARNINGS[message] += 1
        if QuizSubmissions.SHOW_WARNINGS and first:
            print(message)

    def warnings(self):
        """Return {message: count} for the warnings raised reading this file"""
        return dict(QuizSubmissions.WARNINGS)

    # A download carries whole program sources and test-outcome blobs, so rows
    # run well past Python's default 131072-byte field limit. Set when a file
    # is read rather than at import, so that merely importing this module does
    # not alter the csv module's global state for the rest of the program.
    FIELD_SIZE_LIMIT = 1000000

    def __init__(self, filename, show_warnings=True, encoding='utf-8-sig'):
        """Read the .csv file given and record all vital information
           for querying.

           encoding defaults to utf-8-sig because the download is written with
           a byte order mark; plain utf-8 would read it as part of the first
           column's name.
        """
        QuizSubmissions.SHOW_WARNINGS = show_warnings
        QuizSubmissions.WARNINGS = collections.Counter()
        # Map from email to that student's attempts, oldest first. A student
        # has a list even when the quiz allowed only one attempt, so that one
        # code path serves both kinds of quiz.
        self.quiz_attempts = {}
        # True when read from the anonymised download, which identifies a
        # student by a hash of their email and carries no name.
        self.anonymised = False

        # First read all rows, sorting them by student email into a dictionary
        # Record all slot numbers in order to compute question numbers
        csv.field_size_limit(self.FIELD_SIZE_LIMIT)
        with open(filename, encoding=encoding) as infile:
            rdr = csv.DictReader(infile)
            submissions = defaultdict(list)
            slots = set()
            # The anonymised download replaces firstname, lastname and email
            # with a single hash of the email, so that is the identifier to key
            # on. Decided from the header rather than per row, so that a file
            # missing an email from one row alone is still reported as a fault.
            idcolumn = 'email'
            if rdr.fieldnames and 'email' not in rdr.fieldnames:
                if 'hashed_email' in rdr.fieldnames:
                    idcolumn = 'hashed_email'
                    self.anonymised = True
                else:
                    raise ValueError(
                        "{} has neither an email nor a hashed_email column, so its "
                        "rows cannot be attributed to students".format(filename))

            for row in rdr:
                if not row.get(idcolumn):
                    QuizSubmissions.warn(
                        "*** Warning: row with no {} - ignored".format(idcolumn))
                    continue
                email = row[idcolumn]
                try:
                    slot = int(row['slot'])
                    slots.add(slot)
                except ValueError:
                    pass
                except TypeError:
                    pass
                submissions[email].append(row)

            # We now have all slots, so can compute question numbers
            slotnums = sorted(slots)
            slot2qnum_map = { slot : qnum for qnum, slot in enumerate(slotnums, 1)}
            slot2qnum_map[0] = 0

            multiples = 0
            for email, rows in submissions.items():
                # Split the student's rows by quiz attempt. Sorted numerically,
                # not as the strings the csv gives: by string, attempt 10 would
                # come before attempt 9 and the attempts would be misordered,
                # which matters because the last of them is what subscripting
                # returns.
                byattempt = defaultdict(list)
                for row in rows:
                    byattempt[int(row['quizattemptid'])].append(row)
                self.quiz_attempts[email] = [
                    QuizAttempt(email, attemptrows, slot2qnum_map)
                    for _, attemptrows in sorted(byattempt.items())
                ]
                if len(byattempt) > 1:
                    multiples += 1

        # Said once for the file rather than once per student, because a quiz
        # that allows several attempts produces this for nearly everyone. It is
        # worth saying at all because subscripting then reports only the last.
        if multiples:
            QuizSubmissions.warn(
                "*** Note: {} student(s) made more than one attempt; subscripting "
                "gives the last. Use attempts(email) for all of them.".format(multiples))


    def email_key(self, email):
        """Return the dictionary key for an email, a bare username, or the
           hashed email of an anonymised download - for which appending a
           domain would be wrong, so the key is taken as given where it is one.
        """
        if '@' in email or email in self.quiz_attempts:
            return email
        return email + '@uclive.ac.nz'


    def __getitem__(self, email):
        """Subscripting self with an email (or a username) returns the
           QuizAttempt object for the specified student's last attempt.
           Use attempts() to get all of them.
        """
        return self.quiz_attempts[self.email_key(email)][-1]


    def attempts(self, email):
        """Return the list of all the given student's attempts, oldest first.
           The list has one element for a quiz allowing a single attempt.
        """
        return self.quiz_attempts[self.email_key(email)]


    def all_attempts(self):
        """Iterate over (email, QuizAttempt) for every attempt by every
           student, rather than just the last of each.
        """
        for email, attempts in self.quiz_attempts.items():
            for attempt in attempts:
                yield email, attempt


    def num_attempts(self):
        """Return the total number of quiz attempts, which is larger than
           len(self) when the quiz allowed more than one.
        """
        return sum(len(attempts) for attempts in self.quiz_attempts.values())


    def __contains__(self, email):
        return self.email_key(email) in self.quiz_attempts


    def __iter__(self):
        """Iterates over the keys (emails) of the set of quiz attempts"""
        return self.quiz_attempts.__iter__()


    def __len__(self):
        """The number of students who submitted, not the number of attempts"""
        return len(self.quiz_attempts)


    def items(self):
        """Returns (email, last attempt) pairs. See all_attempts() for the
           pairs of every attempt.
        """
        return [(email, attempts[-1]) for email, attempts in self.quiz_attempts.items()]

    def values(self):
        """Returns each student's last attempt"""
        return [attempts[-1] for attempts in self.quiz_attempts.values()]

    def keys(self):
        """Returns all the emails (keys) of users who submitted"""
        return self.quiz_attempts.keys()


    def __repr__(self):
        return "QuizSubmissions({})".format(self.quiz_attempts)


