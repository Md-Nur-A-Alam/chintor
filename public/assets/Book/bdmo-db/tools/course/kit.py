"""Small helpers for writing course sessions."""


def L(core, title, hook, play, q, how, a, xq, xa, trap, mission, check, stretch=""):
    """A lesson.  q/how/a: worked example; xq/xa: exit ticket; check: Python that must be True for both answers."""
    return dict(kind="lesson", core=core.split(), stretch=stretch.split(), title=title, hook=hook, play=play, q=q,
                how=how, a=a, xq=xq, xa=xa, trap=trap, mission=mission, check=check)


def T(title, paper, steps, mission, core=""):
    """A timed paper.  paper = (year, round, set) taken whole from the database and kept out of all practice."""
    return dict(kind="mock", core=core.split(), stretch=[], title=title, paper=paper, steps=steps, mission=mission)


def C(title, steps, mission, core="", stretch=""):
    """A clinic, review or event session."""
    return dict(kind="clinic", core=core.split(), stretch=stretch.split(), title=title, steps=steps, mission=mission)


def D(q, a, topic, check):
    """A diagnostic item."""
    return dict(q=q, a=a, topic=topic, check=check)
