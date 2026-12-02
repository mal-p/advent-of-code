const { loadInput } = require('./lib/input');

const waypointsMod6 = {
    'r': 0,
    'o': 1,
    'y': 2,
    'g': 3,
    'b': 4,
    'v': 5,
};

const part1 = (robotProg) => {
    let pos = 'r'; // starting position is red waypoint
    let numMoves = 0;

    robotProg.forEach((nextPos) => {
        let m = waypointsMod6[nextPos] - waypointsMod6[pos];
        if (m <= 0) {
            m += 6
        }

        numMoves += m;
        pos = nextPos;
    });

    console.log(`Part 1 total distance ${numMoves}`);
};

const part2 = (robotProg) => {
    const orderedWaypoints = ['r', 'v', 'b', 'g', 'y', 'o'];

    const counts = Object.fromEntries(
        orderedWaypoints.map((key) => [key, 0])
    );

    robotProg.forEach((waypoint) => {
        counts[waypoint] += 1;
    });

    // find next moves
    let pos = 'r';
    let numMoves = 0;

    let wayPtIdx = -1;
    while (wayPtIdx < orderedWaypoints.length - 1) {
        wayPtIdx += 1;
        const nextPos = orderedWaypoints[wayPtIdx];
        const total = counts[nextPos];

        if (total > 0) {
            let dist = waypointsMod6[nextPos] - waypointsMod6[pos];
            if (dist <= 0) {
                dist += 6;
            }

            numMoves += (dist + 6 * (total - 1));
            pos = nextPos;
        }
    }

    console.log(`Part 2 total distance ${numMoves}`);
};

const robotProg = loadInput()[0].split('');
part1(robotProg);
part2(robotProg);
