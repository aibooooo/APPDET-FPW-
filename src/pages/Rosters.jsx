import Navbar from '../components/Navbar';
import Footer from '../components/Footer';
import Placeholder from '../components/Placeholder';
import ScrollReveal from '../components/ScrollReveal';
import './Rosters.css';

const mens = [
  { name: 'THUNDER', sub: 'Heavyweight Champion' },
  { name: 'BLAZE', sub: 'The Inferno' },
  { name: 'VENOM', sub: 'The Striker' },
  { name: 'PHANTOM', sub: 'Shadow Division' },
  { name: 'IRON MIKE', sub: 'Powerhouse' },
  { name: 'RAPTOR', sub: 'High Flyer' },
  { name: 'KONG', sub: 'The Destroyer' },
  { name: 'SCORPION', sub: 'Submission King' },
];

const womens = [
  { name: 'NOVA', sub: 'Women\'s Champion' },
  { name: 'VALKYRIE', sub: 'The Warrior' },
  { name: 'TEMPEST', sub: 'Storm Chaser' },
  { name: 'PHOENIX', sub: 'Rising Star' },
  { name: 'DIAMOND', sub: 'Unbreakable' },
  { name: 'SHADOW', sub: 'Stealth Division' },
  { name: 'LUNA', sub: 'The Mystic' },
  { name: 'TIGRESS', sub: 'The Predator' },
];

function RosterMarquee({ wrestlers, direction = 'left' }) {
  const doubled = [...wrestlers, ...wrestlers];
  return (
    <div className="roster-marquee-wrap">
      <div className={`roster-marquee ${direction}`}>
        {doubled.map((w, i) => (
          <div className="roster-card" key={i}>
            <Placeholder width={200} height={260} type="portrait" />
            <div className="roster-card-info">
              <h3 className="roster-card-name">{w.name}</h3>
              <p className="roster-card-sub">{w.sub}</p>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}

export default function Rosters() {
  return (
    <div className="rosters-page">
      <Navbar />

      <section className="rosters-hero">
        <ScrollReveal>
          <h1 className="rosters-heading">THE ROSTER</h1>
          <p className="rosters-sub">Filipino Pro-Wrestling's finest athletes</p>
        </ScrollReveal>
      </section>

      <section className="roster-division">
        <ScrollReveal>
          <h2 className="division-title">MEN&rsquo;S DIVISION</h2>
        </ScrollReveal>
        <RosterMarquee wrestlers={mens} direction="left" />
      </section>

      <section className="roster-division">
        <ScrollReveal>
          <h2 className="division-title">WOMEN&rsquo;S DIVISION</h2>
        </ScrollReveal>
        <RosterMarquee wrestlers={womens} direction="right" />
      </section>

      <Footer />
    </div>
  );
}
