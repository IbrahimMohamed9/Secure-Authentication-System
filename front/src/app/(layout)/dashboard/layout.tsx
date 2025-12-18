export const metadata = {
  title: "Dashboard",
  description: "User dashboard for the secure authentication system",
};

export default function DashboardLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <div className="dashboard-container p-4">
      <h1 className="text-2xl font-bold mb-4">Dashboard</h1>
      <div className="dashboard-content bg-white p-6 rounded-lg shadow-md">
        {children}
      </div>
    </div>
  );
}
