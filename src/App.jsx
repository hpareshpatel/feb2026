import { useState } from 'react';
import PptxGenJS from 'pptxgenjs';
import { saveAs } from 'file-saver';
import { supabase } from './supabaseClient';

const DEFAULT_TABLE = 'presentations';
const DEFAULT_COLUMNS = 'title,summary,owner,created_at';

function App() {
  const [tableName, setTableName] = useState(DEFAULT_TABLE);
  const [columns, setColumns] = useState(DEFAULT_COLUMNS);
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState('');

  const createDeckFromRows = async (rows) => {
    const pptx = new PptxGenJS();
    pptx.author = 'React + Vite + Supabase App';
    pptx.subject = 'Supabase data export';
    pptx.title = 'Supabase Data Deck';
    pptx.layout = 'LAYOUT_WIDE';

    const titleSlide = pptx.addSlide();
    titleSlide.background = { color: 'F8FAFC' };
    titleSlide.addText('Supabase Data Report', {
      x: 0.5,
      y: 1.2,
      w: 12,
      h: 0.8,
      bold: true,
      color: '0F172A',
      fontSize: 36
    });
    titleSlide.addText(`Rows exported: ${rows.length}`, {
      x: 0.5,
      y: 2.1,
      w: 12,
      h: 0.4,
      color: '334155',
      fontSize: 16
    });

    rows.forEach((row, index) => {
      const slide = pptx.addSlide();
      slide.background = { color: 'FFFFFF' };

      slide.addText(`Record ${index + 1}`, {
        x: 0.5,
        y: 0.3,
        w: 12,
        h: 0.5,
        bold: true,
        fontSize: 24,
        color: '1E293B'
      });

      const entries = Object.entries(row);
      const rowHeight = 0.45;
      const startY = 1.0;
      entries.forEach(([key, value], i) => {
        slide.addShape(pptx.ShapeType.roundRect, {
          x: 0.5,
          y: startY + i * rowHeight,
          w: 12,
          h: 0.35,
          radius: 0.03,
          fill: { color: i % 2 === 0 ? 'F1F5F9' : 'E2E8F0' },
          line: { color: 'CBD5E1', pt: 0.5 }
        });

        slide.addText(`${key}: ${value ?? '-'}`, {
          x: 0.7,
          y: startY + i * rowHeight + 0.05,
          w: 11.6,
          h: 0.25,
          fontSize: 12,
          color: '0F172A'
        });
      });
    });

    const blob = await pptx.write({ outputType: 'blob' });
    saveAs(blob, `supabase-report-${new Date().toISOString().slice(0, 10)}.pptx`);
  };

  const handleGeneratePptx = async () => {
    setLoading(true);
    setMessage('Fetching data from Supabase...');

    try {
      const selectColumns = columns
        .split(',')
        .map((column) => column.trim())
        .filter(Boolean)
        .join(',');

      const { data, error } = await supabase.from(tableName).select(selectColumns || '*').limit(15);

      if (error) {
        throw error;
      }

      if (!data || data.length === 0) {
        setMessage('No rows found. Check table name or data availability.');
        return;
      }

      setMessage('Generating PowerPoint file...');
      await createDeckFromRows(data);
      setMessage('Done! PPTX downloaded.');
    } catch (err) {
      setMessage(`Error: ${err.message}`);
    } finally {
      setLoading(false);
    }
  };

  return (
    <main className="app-shell">
      <section className="card">
        <h1>Supabase → PPTX Generator</h1>
        <p>
          Fetch rows from Supabase and export them into a PowerPoint presentation using React + Vite.
        </p>

        <label htmlFor="tableName">Supabase table</label>
        <input
          id="tableName"
          value={tableName}
          onChange={(event) => setTableName(event.target.value)}
          placeholder="presentations"
        />

        <label htmlFor="columns">Columns (comma-separated)</label>
        <input
          id="columns"
          value={columns}
          onChange={(event) => setColumns(event.target.value)}
          placeholder="title,summary,owner"
        />

        <button type="button" onClick={handleGeneratePptx} disabled={loading}>
          {loading ? 'Working...' : 'Generate PPTX'}
        </button>

        <pre className="status" aria-live="polite">
          {message || 'Ready.'}
        </pre>
      </section>
    </main>
  );
}

export default App;
