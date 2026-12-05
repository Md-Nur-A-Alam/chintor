"""The learning graph: which topics must be met before which.  concept -> prerequisites (concept ids of concepts.py).
build_course.py stops if a course teaches a topic before one of its prerequisites."""
PRE = {k: v.split() for k, v in {
    "ops": "", "frac": "ops", "ratio": "frac", "pct": "frac ratio", "avg": "ops", "age": "ops", "money": "ops",
    "work": "frac ratio", "speed": "ratio", "clock": "ops", "digits": "ops", "palin": "digits", "parity": "ops",
    "divis": "digits parity", "factors": "divis", "prime": "factors", "gcdlcm": "factors prime", "remainder": "divis",
    "lastdigit": "remainder seq", "square": "factors", "factorial": "factors count", "consec": "seq avg",
    "dioph": "eq divis", "base": "digits", "seq": "ops", "eq": "ops", "poly": "eq ident", "ident": "eq",
    "expo": "ops factors", "func": "ops seq", "ineq": "eq", "maxmin": "ops logic", "floor": "frac divis",
    "angle": "", "triangle": "angle", "quad": "angle", "polygon": "triangle", "perim": "ops", "area": "perim quad",
    "circle": "perim area", "cthm": "circle triangle", "pyth": "triangle", "similar": "triangle ratio",
    "centers": "triangle similar", "coord": "ops area", "solid": "area", "figcount": "count", "fold": "angle",
    "count": "ops", "perm": "count", "choose": "perm", "distrib": "choose", "path": "count seq",
    "prob": "count frac", "pigeon": "logic", "incl": "count divis", "game": "logic parity remainder",
    "graph": "count", "invar": "parity", "grid": "count parity", "logic": "", "liar": "logic",
    "crypt": "logic digits", "optim": "logic maxmin", "proof": "logic parity",
}.items()}
