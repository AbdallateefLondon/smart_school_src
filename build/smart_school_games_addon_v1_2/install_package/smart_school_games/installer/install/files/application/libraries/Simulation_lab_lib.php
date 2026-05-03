<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Simulation_lab_lib
{
    private $base_url = 'https://phet.colorado.edu/sims/html/';

    public function categories()
    {
        return array('Mathematics', 'Physics', 'Chemistry', 'Biology', 'General Science');
    }

    public function all()
    {
        $items = array();
        foreach ($this->catalog() as $item) {
            $items[] = $this->hydrate($item);
        }

        return $items;
    }

    public function get($slug)
    {
        foreach ($this->all() as $item) {
            if ($item['slug'] === $slug) {
                return $item;
            }
        }

        return null;
    }

    public function filtered($filters = array())
    {
        $category   = isset($filters['category']) ? trim((string) $filters['category']) : '';
        $difficulty = isset($filters['difficulty']) ? trim((string) $filters['difficulty']) : '';
        $search     = isset($filters['search']) ? strtolower(trim((string) $filters['search'])) : '';

        $items = array();
        foreach ($this->all() as $item) {
            if ($category !== '' && $item['category'] !== $category) {
                continue;
            }

            if ($difficulty !== '' && (string) $item['difficulty'] !== $difficulty) {
                continue;
            }

            if ($search !== '') {
                $haystack = strtolower($item['title'] . ' ' . $item['category'] . ' ' . $item['concept'] . ' ' . $item['summary']);
                if (strpos($haystack, $search) === false) {
                    continue;
                }
            }

            $items[] = $item;
        }

        return $items;
    }

    private function hydrate($item)
    {
        $slug = $item['slug'];
        $item['embed_url'] = $this->base_url . $slug . '/latest/' . $slug . '_en.html';
        $item['thumbnail'] = $this->base_url . $slug . '/latest/' . $slug . '-600.png';
        $item['page_url']  = 'https://phet.colorado.edu/en/simulations/' . $slug;
        $item['source']    = 'PhET Interactive Simulations, University of Colorado Boulder';

        return $item;
    }

    private function catalog()
    {
        return array_merge(array(
            array(
                'slug'         => 'graphing-slope-intercept',
                'title'        => 'Graphing Slope-Intercept',
                'category'     => 'Mathematics',
                'difficulty'   => 4,
                'concept'      => 'Linear equations',
                'summary'      => 'Change slope and intercept, then watch the line and equation respond instantly.',
                'interactions' => array('sliders', 'movable points', 'live graph'),
            ),
            array(
                'slug'         => 'graphing-lines',
                'title'        => 'Graphing Lines',
                'category'     => 'Mathematics',
                'difficulty'   => 4,
                'concept'      => 'Coordinate geometry',
                'summary'      => 'Build lines from points, slope, and intercept while comparing multiple forms.',
                'interactions' => array('drag points', 'equation controls', 'live graph'),
            ),
            array(
                'slug'         => 'function-builder',
                'title'        => 'Function Builder',
                'category'     => 'Mathematics',
                'difficulty'   => 5,
                'concept'      => 'Functions',
                'summary'      => 'Send numbers through machines and see how rules transform inputs into outputs.',
                'interactions' => array('drag cards', 'rule machine', 'input/output feedback'),
            ),
            array(
                'slug'         => 'area-builder',
                'title'        => 'Area Builder',
                'category'     => 'Mathematics',
                'difficulty'   => 3,
                'concept'      => 'Area and arrays',
                'summary'      => 'Construct shapes from tiles and connect visual area with multiplication.',
                'interactions' => array('drag tiles', 'measurement', 'instant feedback'),
            ),
            array(
                'slug'         => 'area-model-algebra',
                'title'        => 'Area Model Algebra',
                'category'     => 'Mathematics',
                'difficulty'   => 6,
                'concept'      => 'Algebraic multiplication',
                'summary'      => 'Use area models to multiply expressions and see symbolic algebra visually.',
                'interactions' => array('drag terms', 'algebra tiles', 'live expressions'),
            ),
            array(
                'slug'         => 'fractions-intro',
                'title'        => 'Fractions Intro',
                'category'     => 'Mathematics',
                'difficulty'   => 2,
                'concept'      => 'Fractions',
                'summary'      => 'Represent fractions with shapes, numbers, and number lines.',
                'interactions' => array('drag pieces', 'visual models', 'comparison'),
            ),
            array(
                'slug'         => 'number-line-distance',
                'title'        => 'Number Line Distance',
                'category'     => 'Mathematics',
                'difficulty'   => 3,
                'concept'      => 'Absolute distance',
                'summary'      => 'Move points along a number line to understand distance and direction.',
                'interactions' => array('drag points', 'distance feedback', 'number line'),
            ),
            array(
                'slug'         => 'trig-tour',
                'title'        => 'Trig Tour',
                'category'     => 'Mathematics',
                'difficulty'   => 7,
                'concept'      => 'Trigonometry',
                'summary'      => 'Explore sine, cosine, and tangent through a dynamic unit circle.',
                'interactions' => array('drag angle', 'live graph', 'measurement'),
            ),
            array(
                'slug'         => 'forces-and-motion-basics',
                'title'        => 'Forces and Motion: Basics',
                'category'     => 'Physics',
                'difficulty'   => 4,
                'concept'      => 'Net force and motion',
                'summary'      => 'Push and pull objects while friction, mass, and force change the motion.',
                'interactions' => array('drag force', 'sliders', 'motion animation'),
            ),
            array(
                'slug'         => 'projectile-motion',
                'title'        => 'Projectile Motion',
                'category'     => 'Physics',
                'difficulty'   => 6,
                'concept'      => 'Trajectory',
                'summary'      => 'Launch projectiles and measure how speed, angle, and gravity affect range.',
                'interactions' => array('angle control', 'sliders', 'measure tools'),
            ),
            array(
                'slug'         => 'gravity-force-lab-basics',
                'title'        => 'Gravity Force Lab: Basics',
                'category'     => 'Physics',
                'difficulty'   => 5,
                'concept'      => 'Gravitational force',
                'summary'      => 'Move masses and compare how distance and mass change gravitational force.',
                'interactions' => array('drag masses', 'force readouts', 'distance ruler'),
            ),
            array(
                'slug'         => 'gravity-and-orbits',
                'title'        => 'Gravity and Orbits',
                'category'     => 'Physics',
                'difficulty'   => 7,
                'concept'      => 'Orbital motion',
                'summary'      => 'Change gravity and velocity to see planets, moons, and satellites orbit.',
                'interactions' => array('drag bodies', 'toggle gravity', 'animated orbit'),
            ),
            array(
                'slug'         => 'circuit-construction-kit-dc',
                'title'        => 'Circuit Construction Kit: DC',
                'category'     => 'Physics',
                'difficulty'   => 6,
                'concept'      => 'Electric circuits',
                'summary'      => 'Build circuits with wires, bulbs, batteries, and meters, then watch current flow.',
                'interactions' => array('drag components', 'meters', 'current animation'),
            ),
            array(
                'slug'         => 'circuit-construction-kit-dc-virtual-lab',
                'title'        => 'Circuit Construction Kit: Virtual Lab',
                'category'     => 'Physics',
                'difficulty'   => 7,
                'concept'      => 'Circuit investigation',
                'summary'      => 'Run open circuit experiments with virtual meters and realistic components.',
                'interactions' => array('wire building', 'meter probes', 'live readings'),
            ),
            array(
                'slug'         => 'energy-skate-park',
                'title'        => 'Energy Skate Park',
                'category'     => 'Physics',
                'difficulty'   => 5,
                'concept'      => 'Energy conservation',
                'summary'      => 'Build tracks and observe kinetic, potential, thermal, and total energy.',
                'interactions' => array('drag track', 'energy graph', 'animation'),
            ),
            array(
                'slug'         => 'wave-on-a-string',
                'title'        => 'Wave on a String',
                'category'     => 'Physics',
                'difficulty'   => 4,
                'concept'      => 'Wave behavior',
                'summary'      => 'Shake a string and change tension, damping, amplitude, and frequency.',
                'interactions' => array('oscillator controls', 'sliders', 'wave animation'),
            ),
            array(
                'slug'         => 'bending-light',
                'title'        => 'Bending Light',
                'category'     => 'Physics',
                'difficulty'   => 6,
                'concept'      => 'Refraction',
                'summary'      => 'Send light through materials and measure reflection, refraction, and angle.',
                'interactions' => array('drag laser', 'material sliders', 'protractor'),
            ),
            array(
                'slug'         => 'geometric-optics',
                'title'        => 'Geometric Optics',
                'category'     => 'Physics',
                'difficulty'   => 6,
                'concept'      => 'Lenses and images',
                'summary'      => 'Move objects and lenses to see how images form in real time.',
                'interactions' => array('drag lens', 'ray tracing', 'measurement'),
            ),
            array(
                'slug'         => 'density',
                'title'        => 'Density',
                'category'     => 'Physics',
                'difficulty'   => 4,
                'concept'      => 'Mass, volume, and density',
                'summary'      => 'Compare floating and sinking by changing mass, volume, and material.',
                'interactions' => array('drag blocks', 'scale', 'water tank'),
            ),
            array(
                'slug'         => 'balloons-and-static-electricity',
                'title'        => 'Balloons and Static Electricity',
                'category'     => 'Physics',
                'difficulty'   => 3,
                'concept'      => 'Electric charge',
                'summary'      => 'Rub balloons, move charges, and see attraction and repulsion visually.',
                'interactions' => array('drag balloon', 'charge display', 'instant force'),
            ),
            array(
                'slug'         => 'masses-and-springs',
                'title'        => 'Masses and Springs',
                'category'     => 'Physics',
                'difficulty'   => 5,
                'concept'      => 'Oscillation',
                'summary'      => 'Hang masses on springs and study stretch, period, damping, and gravity.',
                'interactions' => array('drag masses', 'rulers', 'motion graph'),
            ),
            array(
                'slug'         => 'pendulum-lab',
                'title'        => 'Pendulum Lab',
                'category'     => 'Physics',
                'difficulty'   => 5,
                'concept'      => 'Periodic motion',
                'summary'      => 'Change length, mass, gravity, and friction to investigate pendulum period.',
                'interactions' => array('drag pendulum', 'stopwatch', 'sliders'),
            ),
            array(
                'slug'         => 'build-an-atom',
                'title'        => 'Build an Atom',
                'category'     => 'Chemistry',
                'difficulty'   => 5,
                'concept'      => 'Atomic structure',
                'summary'      => 'Add protons, neutrons, and electrons, then observe element, charge, and mass.',
                'interactions' => array('drag particles', 'periodic feedback', 'charge readout'),
            ),
            array(
                'slug'         => 'build-a-nucleus',
                'title'        => 'Build a Nucleus',
                'category'     => 'Chemistry',
                'difficulty'   => 7,
                'concept'      => 'Nuclear structure',
                'summary'      => 'Assemble nuclei and explore stability with protons and neutrons.',
                'interactions' => array('drag nucleons', 'stability feedback', 'isotope model'),
            ),
            array(
                'slug'         => 'build-a-molecule',
                'title'        => 'Build a Molecule',
                'category'     => 'Chemistry',
                'difficulty'   => 4,
                'concept'      => 'Molecular structure',
                'summary'      => 'Combine atoms to build molecules and connect formulas with structures.',
                'interactions' => array('drag atoms', 'molecule collection', 'formula feedback'),
            ),
            array(
                'slug'         => 'molecule-shapes',
                'title'        => 'Molecule Shapes',
                'category'     => 'Chemistry',
                'difficulty'   => 6,
                'concept'      => 'Molecular geometry',
                'summary'      => 'Add atoms and lone pairs to visualize three-dimensional molecular shapes.',
                'interactions' => array('drag atoms', '3D rotation', 'geometry feedback'),
            ),
            array(
                'slug'         => 'molecule-polarity',
                'title'        => 'Molecule Polarity',
                'category'     => 'Chemistry',
                'difficulty'   => 7,
                'concept'      => 'Electronegativity',
                'summary'      => 'Change atoms and shape to see bond dipoles and molecular polarity.',
                'interactions' => array('drag atoms', 'dipole vectors', 'electric field'),
            ),
            array(
                'slug'         => 'ph-scale',
                'title'        => 'pH Scale',
                'category'     => 'Chemistry',
                'difficulty'   => 4,
                'concept'      => 'Acids and bases',
                'summary'      => 'Dilute solutions, compare pH, and see particle-level changes.',
                'interactions' => array('solution controls', 'pH meter', 'particle view'),
            ),
            array(
                'slug'         => 'acid-base-solutions',
                'title'        => 'Acid-Base Solutions',
                'category'     => 'Chemistry',
                'difficulty'   => 6,
                'concept'      => 'Equilibrium and strength',
                'summary'      => 'Compare strong and weak acids and bases using probes and concentration views.',
                'interactions' => array('pH probe', 'conductivity meter', 'particle model'),
            ),
            array(
                'slug'         => 'concentration',
                'title'        => 'Concentration',
                'category'     => 'Chemistry',
                'difficulty'   => 5,
                'concept'      => 'Molarity',
                'summary'      => 'Add solute and water, evaporate solution, and measure concentration.',
                'interactions' => array('dropper', 'sliders', 'concentration meter'),
            ),
            array(
                'slug'         => 'beers-law-lab',
                'title'        => 'Beer\'s Law Lab',
                'category'     => 'Chemistry',
                'difficulty'   => 7,
                'concept'      => 'Absorbance',
                'summary'      => 'Shine light through solutions and connect concentration with absorbance.',
                'interactions' => array('light source', 'detector', 'live measurements'),
            ),
            array(
                'slug'         => 'reactants-products-and-leftovers',
                'title'        => 'Reactants, Products, and Leftovers',
                'category'     => 'Chemistry',
                'difficulty'   => 5,
                'concept'      => 'Stoichiometry',
                'summary'      => 'Mix reactants and see products, limiting reactants, and leftovers.',
                'interactions' => array('drag reactants', 'reaction view', 'amount feedback'),
            ),
            array(
                'slug'         => 'balancing-chemical-equations',
                'title'        => 'Balancing Chemical Equations',
                'category'     => 'Chemistry',
                'difficulty'   => 5,
                'concept'      => 'Conservation of atoms',
                'summary'      => 'Adjust coefficients and see whether atoms are conserved on both sides.',
                'interactions' => array('number controls', 'atom counters', 'balance feedback'),
            ),
            array(
                'slug'         => 'gas-properties',
                'title'        => 'Gas Properties',
                'category'     => 'Chemistry',
                'difficulty'   => 7,
                'concept'      => 'Gas laws',
                'summary'      => 'Pump gas particles, heat or cool them, and observe pressure and volume.',
                'interactions' => array('particles', 'piston', 'temperature control'),
            ),
            array(
                'slug'         => 'states-of-matter-basics',
                'title'        => 'States of Matter: Basics',
                'category'     => 'Chemistry',
                'difficulty'   => 4,
                'concept'      => 'Particle motion',
                'summary'      => 'Heat and cool substances to see particles move through solid, liquid, and gas states.',
                'interactions' => array('temperature control', 'particle animation', 'phase changes'),
            ),
            array(
                'slug'         => 'natural-selection',
                'title'        => 'Natural Selection',
                'category'     => 'Biology',
                'difficulty'   => 6,
                'concept'      => 'Evolution',
                'summary'      => 'Change traits and environmental pressure to explore population change.',
                'interactions' => array('trait controls', 'population animation', 'data graph'),
            ),
            array(
                'slug'         => 'gene-expression-essentials',
                'title'        => 'Gene Expression Essentials',
                'category'     => 'Biology',
                'difficulty'   => 7,
                'concept'      => 'Protein synthesis',
                'summary'      => 'Control transcription and translation to see how genes produce proteins.',
                'interactions' => array('molecular controls', 'cell model', 'protein output'),
            ),
            array(
                'slug'         => 'neuron',
                'title'        => 'Neuron',
                'category'     => 'Biology',
                'difficulty'   => 6,
                'concept'      => 'Nerve signals',
                'summary'      => 'Stimulate a neuron and observe membrane potential and ion movement.',
                'interactions' => array('stimulus controls', 'ion channels', 'voltage graph'),
            ),
            array(
                'slug'         => 'membrane-transport',
                'title'        => 'Membrane Transport',
                'category'     => 'Biology',
                'difficulty'   => 6,
                'concept'      => 'Cell membranes',
                'summary'      => 'Explore how molecules cross membranes through channels and transport processes.',
                'interactions' => array('molecule movement', 'membrane model', 'live feedback'),
            ),
            array(
                'slug'         => 'diffusion',
                'title'        => 'Diffusion',
                'category'     => 'Biology',
                'difficulty'   => 5,
                'concept'      => 'Molecular movement',
                'summary'      => 'Watch particles spread from high to low concentration and test variables.',
                'interactions' => array('particle motion', 'barriers', 'concentration feedback'),
            ),
            array(
                'slug'         => 'greenhouse-effect',
                'title'        => 'Greenhouse Effect',
                'category'     => 'General Science',
                'difficulty'   => 6,
                'concept'      => 'Climate and radiation',
                'summary'      => 'Change greenhouse gases and observe how infrared radiation and temperature respond.',
                'interactions' => array('gas controls', 'photon animation', 'temperature graph'),
            ),
            array(
                'slug'         => 'color-vision',
                'title'        => 'Color Vision',
                'category'     => 'General Science',
                'difficulty'   => 4,
                'concept'      => 'Light and perception',
                'summary'      => 'Mix colored light and filters to understand how eyes perceive color.',
                'interactions' => array('light controls', 'filters', 'visual feedback'),
            ),
            array(
                'slug'         => 'under-pressure',
                'title'        => 'Under Pressure',
                'category'     => 'General Science',
                'difficulty'   => 5,
                'concept'      => 'Fluid pressure',
                'summary'      => 'Move pressure sensors through liquid and compare depth and density effects.',
                'interactions' => array('drag sensor', 'density control', 'live readout'),
            ),
            array(
                'slug'         => 'waves-intro',
                'title'        => 'Waves Intro',
                'category'     => 'General Science',
                'difficulty'   => 4,
                'concept'      => 'Wave properties',
                'summary'      => 'Create water, sound, and light waves while changing amplitude and frequency.',
                'interactions' => array('sliders', 'wave animation', 'measurement tools'),
            ),
            array(
                'slug'         => 'sound-waves',
                'title'        => 'Sound Waves',
                'category'     => 'General Science',
                'difficulty'   => 5,
                'concept'      => 'Sound propagation',
                'summary'      => 'Explore pressure waves, frequency, and amplitude with visual sound models.',
                'interactions' => array('speaker controls', 'wave display', 'measurements'),
            ),
            array(
                'slug'         => 'energy-forms-and-changes',
                'title'        => 'Energy Forms and Changes',
                'category'     => 'General Science',
                'difficulty'   => 5,
                'concept'      => 'Energy transfer',
                'summary'      => 'Connect systems and observe how energy moves and transforms.',
                'interactions' => array('drag systems', 'energy symbols', 'thermometers'),
            ),
        ), $this->expandedCatalog());
    }

    private function expandedCatalog()
    {
        return array(
            array(
                'slug'         => 'arithmetic',
                'title'        => 'Arithmetic',
                'category'     => 'Mathematics',
                'difficulty'   => 2,
                'concept'      => 'Number operations',
                'summary'      => 'Build fluency with addition, subtraction, multiplication, and division using visual feedback.',
                'interactions' => array('number controls', 'instant feedback', 'practice modes'),
            ),
            array(
                'slug'         => 'build-a-fraction',
                'title'        => 'Build a Fraction',
                'category'     => 'Mathematics',
                'difficulty'   => 3,
                'concept'      => 'Equivalent fractions',
                'summary'      => 'Create fractions from pieces and connect visual models with symbolic values.',
                'interactions' => array('drag pieces', 'fraction builder', 'equivalence checks'),
            ),
            array(
                'slug'         => 'equality-explorer',
                'title'        => 'Equality Explorer',
                'category'     => 'Mathematics',
                'difficulty'   => 4,
                'concept'      => 'Equation balance',
                'summary'      => 'Manipulate both sides of an equation and see equality as a balanced system.',
                'interactions' => array('drag terms', 'balance model', 'live equations'),
            ),
            array(
                'slug'         => 'equality-explorer-basics',
                'title'        => 'Equality Explorer: Basics',
                'category'     => 'Mathematics',
                'difficulty'   => 3,
                'concept'      => 'Equality',
                'summary'      => 'Use basic objects and numbers to understand what makes two sides equal.',
                'interactions' => array('drag objects', 'balance scale', 'equation feedback'),
            ),
            array(
                'slug'         => 'expression-exchange',
                'title'        => 'Expression Exchange',
                'category'     => 'Mathematics',
                'difficulty'   => 5,
                'concept'      => 'Equivalent expressions',
                'summary'      => 'Trade and transform expressions while preserving mathematical value.',
                'interactions' => array('expression cards', 'equivalence checks', 'strategy feedback'),
            ),
            array(
                'slug'         => 'function-builder-basics',
                'title'        => 'Function Builder: Basics',
                'category'     => 'Mathematics',
                'difficulty'   => 4,
                'concept'      => 'Input-output rules',
                'summary'      => 'Explore simple function machines and discover how rules change inputs.',
                'interactions' => array('drag numbers', 'function machine', 'output feedback'),
            ),
            array(
                'slug'         => 'graphing-quadratics',
                'title'        => 'Graphing Quadratics',
                'category'     => 'Mathematics',
                'difficulty'   => 7,
                'concept'      => 'Parabolas',
                'summary'      => 'Adjust quadratic coefficients and connect equation form to graph shape.',
                'interactions' => array('sliders', 'live parabola', 'vertex feedback'),
            ),
            array(
                'slug'         => 'least-squares-regression',
                'title'        => 'Least-Squares Regression',
                'category'     => 'Mathematics',
                'difficulty'   => 8,
                'concept'      => 'Data modeling',
                'summary'      => 'Fit lines to data and see how residuals and squared error drive best-fit models.',
                'interactions' => array('drag data points', 'residual display', 'fit line'),
            ),
            array(
                'slug'         => 'curve-fitting',
                'title'        => 'Curve Fitting',
                'category'     => 'Mathematics',
                'difficulty'   => 8,
                'concept'      => 'Mathematical modeling',
                'summary'      => 'Test model curves against data and observe how parameters change fit quality.',
                'interactions' => array('parameter sliders', 'data points', 'curve feedback'),
            ),
            array(
                'slug'         => 'make-a-ten',
                'title'        => 'Make a Ten',
                'category'     => 'Mathematics',
                'difficulty'   => 2,
                'concept'      => 'Number sense',
                'summary'      => 'Compose and decompose numbers to build tens visually and strategically.',
                'interactions' => array('drag counters', 'ten frames', 'number feedback'),
            ),
            array(
                'slug'         => 'number-play',
                'title'        => 'Number Play',
                'category'     => 'Mathematics',
                'difficulty'   => 2,
                'concept'      => 'Early numeracy',
                'summary'      => 'Investigate counting, grouping, and number representation through playful models.',
                'interactions' => array('drag objects', 'counting models', 'visual feedback'),
            ),
            array(
                'slug'         => 'proportion-playground',
                'title'        => 'Proportion Playground',
                'category'     => 'Mathematics',
                'difficulty'   => 5,
                'concept'      => 'Ratios and proportionality',
                'summary'      => 'Change ratios and watch proportional relationships respond visually.',
                'interactions' => array('ratio controls', 'visual comparison', 'live values'),
            ),
            array(
                'slug'         => 'unit-rates',
                'title'        => 'Unit Rates',
                'category'     => 'Mathematics',
                'difficulty'   => 5,
                'concept'      => 'Rates',
                'summary'      => 'Compare quantities and convert relationships into meaningful unit rates.',
                'interactions' => array('ratio tables', 'graphs', 'rate feedback'),
            ),
            array(
                'slug'         => 'vector-addition',
                'title'        => 'Vector Addition',
                'category'     => 'Mathematics',
                'difficulty'   => 6,
                'concept'      => 'Vectors',
                'summary'      => 'Drag vectors and see resultant magnitude and direction update instantly.',
                'interactions' => array('drag vectors', 'resultant arrow', 'component readouts'),
            ),
            array(
                'slug'         => 'vector-addition-equations',
                'title'        => 'Vector Addition: Equations',
                'category'     => 'Mathematics',
                'difficulty'   => 7,
                'concept'      => 'Vector components',
                'summary'      => 'Connect vector diagrams with component equations and coordinate changes.',
                'interactions' => array('component controls', 'equations', 'live diagram'),
            ),
            array(
                'slug'         => 'balancing-act',
                'title'        => 'Balancing Act',
                'category'     => 'Physics',
                'difficulty'   => 4,
                'concept'      => 'Torque and equilibrium',
                'summary'      => 'Place masses on a seesaw and predict balance using torque and distance.',
                'interactions' => array('drag masses', 'balance beam', 'torque feedback'),
            ),
            array(
                'slug'         => 'blackbody-spectrum',
                'title'        => 'Blackbody Spectrum',
                'category'     => 'Physics',
                'difficulty'   => 8,
                'concept'      => 'Thermal radiation',
                'summary'      => 'Change temperature and observe how radiation spectrum and color shift.',
                'interactions' => array('temperature slider', 'spectrum graph', 'color feedback'),
            ),
            array(
                'slug'         => 'charges-and-fields',
                'title'        => 'Charges and Fields',
                'category'     => 'Physics',
                'difficulty'   => 7,
                'concept'      => 'Electric fields',
                'summary'      => 'Place charges and measure electric field strength, direction, and voltage.',
                'interactions' => array('drag charges', 'field sensors', 'voltage map'),
            ),
            array(
                'slug'         => 'coulombs-law',
                'title'        => 'Coulomb\'s Law',
                'category'     => 'Physics',
                'difficulty'   => 6,
                'concept'      => 'Electrostatic force',
                'summary'      => 'Change charge and distance to see how electric force follows Coulomb\'s law.',
                'interactions' => array('drag charges', 'force vectors', 'distance readout'),
            ),
            array(
                'slug'         => 'faradays-law',
                'title'        => 'Faraday\'s Law',
                'category'     => 'Physics',
                'difficulty'   => 7,
                'concept'      => 'Electromagnetic induction',
                'summary'      => 'Move magnets and coils to generate current and visualize induction.',
                'interactions' => array('drag magnet', 'coil meter', 'current feedback'),
            ),
            array(
                'slug'         => 'hookes-law',
                'title'        => 'Hooke\'s Law',
                'category'     => 'Physics',
                'difficulty'   => 5,
                'concept'      => 'Spring force',
                'summary'      => 'Stretch springs, change constants, and connect force with displacement.',
                'interactions' => array('drag spring', 'force meter', 'graph'),
            ),
            array(
                'slug'         => 'john-travoltage',
                'title'        => 'John Travoltage',
                'category'     => 'Physics',
                'difficulty'   => 3,
                'concept'      => 'Static discharge',
                'summary'      => 'Build up charge through friction and observe electric discharge behavior.',
                'interactions' => array('drag foot', 'charge buildup', 'spark feedback'),
            ),
            array(
                'slug'         => 'magnets-and-electromagnets',
                'title'        => 'Magnets and Electromagnets',
                'category'     => 'Physics',
                'difficulty'   => 6,
                'concept'      => 'Magnetism',
                'summary'      => 'Investigate magnetic fields, coils, current, and compass behavior.',
                'interactions' => array('drag compass', 'current controls', 'field visualization'),
            ),
            array(
                'slug'         => 'ohms-law',
                'title'        => 'Ohm\'s Law',
                'category'     => 'Physics',
                'difficulty'   => 5,
                'concept'      => 'Voltage, current, resistance',
                'summary'      => 'Adjust voltage and resistance to see current respond through Ohm\'s law.',
                'interactions' => array('sliders', 'current readout', 'circuit model'),
            ),
            array(
                'slug'         => 'resistance-in-a-wire',
                'title'        => 'Resistance in a Wire',
                'category'     => 'Physics',
                'difficulty'   => 5,
                'concept'      => 'Electrical resistance',
                'summary'      => 'Change wire length, area, and resistivity to see how resistance changes.',
                'interactions' => array('wire controls', 'live formula', 'resistance readout'),
            ),
            array(
                'slug'         => 'my-solar-system',
                'title'        => 'My Solar System',
                'category'     => 'Physics',
                'difficulty'   => 8,
                'concept'      => 'N-body gravity',
                'summary'      => 'Create bodies, adjust velocities, and observe gravitational system behavior.',
                'interactions' => array('drag bodies', 'velocity vectors', 'orbit animation'),
            ),
            array(
                'slug'         => 'capacitor-lab-basics',
                'title'        => 'Capacitor Lab: Basics',
                'category'     => 'Physics',
                'difficulty'   => 7,
                'concept'      => 'Capacitance',
                'summary'      => 'Change plate area, separation, and voltage to explore electric fields and stored energy.',
                'interactions' => array('sliders', 'field display', 'meter readings'),
            ),
            array(
                'slug'         => 'wave-interference',
                'title'        => 'Wave Interference',
                'category'     => 'Physics',
                'difficulty'   => 7,
                'concept'      => 'Interference patterns',
                'summary'      => 'Create waves from multiple sources and observe interference and diffraction patterns.',
                'interactions' => array('source controls', 'wave animation', 'screen patterns'),
            ),
            array(
                'slug'         => 'atomic-interactions',
                'title'        => 'Atomic Interactions',
                'category'     => 'Chemistry',
                'difficulty'   => 7,
                'concept'      => 'Intermolecular forces',
                'summary'      => 'Move atoms together and see attraction, repulsion, and potential energy.',
                'interactions' => array('drag atoms', 'force graph', 'energy curve'),
            ),
            array(
                'slug'         => 'isotopes-and-atomic-mass',
                'title'        => 'Isotopes and Atomic Mass',
                'category'     => 'Chemistry',
                'difficulty'   => 6,
                'concept'      => 'Isotopes',
                'summary'      => 'Mix isotopes and observe how abundance affects average atomic mass.',
                'interactions' => array('isotope mix', 'mass readout', 'abundance controls'),
            ),
            array(
                'slug'         => 'models-of-the-hydrogen-atom',
                'title'        => 'Models of the Hydrogen Atom',
                'category'     => 'Chemistry',
                'difficulty'   => 8,
                'concept'      => 'Atomic models',
                'summary'      => 'Compare historical hydrogen atom models and connect light emission to structure.',
                'interactions' => array('model selection', 'photon view', 'spectral lines'),
            ),
            array(
                'slug'         => 'rutherford-scattering',
                'title'        => 'Rutherford Scattering',
                'category'     => 'Chemistry',
                'difficulty'   => 7,
                'concept'      => 'Nuclear atom evidence',
                'summary'      => 'Fire alpha particles at atoms and observe scattering evidence for the nucleus.',
                'interactions' => array('particle beam', 'nucleus model', 'scattering traces'),
            ),
            array(
                'slug'         => 'molecule-shapes-basics',
                'title'        => 'Molecule Shapes: Basics',
                'category'     => 'Chemistry',
                'difficulty'   => 5,
                'concept'      => 'Basic molecular geometry',
                'summary'      => 'Build simple molecules and rotate them to understand three-dimensional shape.',
                'interactions' => array('add atoms', '3D rotation', 'shape names'),
            ),
            array(
                'slug'         => 'ph-scale-basics',
                'title'        => 'pH Scale: Basics',
                'category'     => 'Chemistry',
                'difficulty'   => 3,
                'concept'      => 'Acid-base scale',
                'summary'      => 'Compare common liquids and see how pH changes with dilution.',
                'interactions' => array('liquid selection', 'dilution controls', 'pH meter'),
            ),
            array(
                'slug'         => 'molarity',
                'title'        => 'Molarity',
                'category'     => 'Chemistry',
                'difficulty'   => 6,
                'concept'      => 'Solution concentration',
                'summary'      => 'Create solutions by changing solute amount and volume, then read molarity.',
                'interactions' => array('solute controls', 'volume slider', 'molarity readout'),
            ),
            array(
                'slug'         => 'molecules-and-light',
                'title'        => 'Molecules and Light',
                'category'     => 'Chemistry',
                'difficulty'   => 7,
                'concept'      => 'Light absorption',
                'summary'      => 'Shine different wavelengths on molecules and observe absorption responses.',
                'interactions' => array('wavelength controls', 'molecule selection', 'energy feedback'),
            ),
        );
    }
}
