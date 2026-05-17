export default function Placeholder({ width = '100%', height = 200, label = '', type = 'landscape' }) {
  const base = {
    width,
    height,
    background: '#111',
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: '4px',
    overflow: 'hidden',
    position: 'relative',
  };

  if (type === 'person') {
    return (
      <div style={base}>
        <svg viewBox="0 0 100 100" style={{ width: '60%', height: '60%', opacity: 0.3 }}>
          <circle cx="50" cy="35" r="18" fill="#555" />
          <ellipse cx="50" cy="85" rx="30" ry="22" fill="#555" />
        </svg>
        {label && <span style={{ position: 'absolute', bottom: 8, fontSize: 11, color: '#666', fontWeight: 600 }}>{label}</span>}
      </div>
    );
  }

  if (type === 'video') {
    return (
      <div style={base}>
        <div style={{ width: 44, height: 44, borderRadius: '50%', background: 'rgba(212,175,55,0.2)', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
          <div style={{ width: 0, height: 0, borderLeft: '16px solid #d4af37', borderTop: '10px solid transparent', borderBottom: '10px solid transparent', marginLeft: 4 }} />
        </div>
        {label && <span style={{ position: 'absolute', bottom: 6, left: 8, fontSize: 10, color: '#888', maxWidth: '90%', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{label}</span>}
      </div>
    );
  }

  return (
    <div style={base}>
      <svg viewBox="0 0 24 24" style={{ width: 32, height: 32, opacity: 0.15 }} fill="#d4af37">
        <path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z" />
      </svg>
      {label && <span style={{ position: 'absolute', bottom: 8, left: 10, right: 10, fontSize: 11, color: '#d4af37', fontWeight: 700, fontFamily: "'Oswald', sans-serif", textShadow: '0 1px 4px rgba(0,0,0,0.8)' }}>{label}</span>}
    </div>
  );
}
