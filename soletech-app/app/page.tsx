"use client"

import type React from "react"

import { useState } from "react"
import { Eye, EyeOff, Mail, User, ArrowLeft } from "lucide-react"

export default function Page() {
  const [currentScreen, setCurrentScreen] = useState("login")
  const [username, setUsername] = useState("")
  const [password, setPassword] = useState("")
  const [showPassword, setShowPassword] = useState(false)
  const [email, setEmail] = useState("")
  const [loading, setLoading] = useState(false)
  const [successMessage, setSuccessMessage] = useState("")
  const [showForgotModal, setShowForgotModal] = useState(false)
  const [showRoleModal, setShowRoleModal] = useState(false)

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault()
    if (!username || !password) {
      alert("Please enter username and password")
      return
    }

    setLoading(true)
    try {
      const response = await fetch("https://your-api.com/login", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ username, password }),
      })

      if (response.ok) {
        alert("Login successful!")
        setUsername("")
        setPassword("")
      } else {
        alert("Invalid username or password")
      }
    } catch (error) {
      alert("Failed to connect to server")
    } finally {
      setLoading(false)
    }
  }

  const handleForgotPassword = async (e: React.FormEvent) => {
    e.preventDefault()
    if (!email) {
      alert("Please enter your email")
      return
    }

    setLoading(true)
    try {
      const response = await fetch("https://your-api.com/forgot-password", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email }),
      })

      if (response.ok) {
        alert("Password reset link sent to your email")
        setEmail("")
        setShowForgotModal(false)
      } else {
        alert("Failed to send password reset")
      }
    } catch (error) {
      alert("Failed to connect to server")
    } finally {
      setLoading(false)
    }
  }

  const handleRegister = async (e: React.FormEvent, role: string) => {
    e.preventDefault()
    const formData = new FormData(e.currentTarget as HTMLFormElement)
    const data: Record<string, string> = {}
    formData.forEach((value, key) => {
      data[key] = value.toString()
    })

    if (!data.email || !data.username || !data.password || !data.confirmPassword) {
      alert("Please fill in all fields")
      return
    }

    if (data.password !== data.confirmPassword) {
      alert("Passwords do not match")
      return
    }

    setLoading(true)
    try {
      const endpoint = role === "buyer" ? "/register/buyer" : "/register/seller"
      const response = await fetch(`https://your-api.com${endpoint}`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ ...data, role }),
      })

      if (response.ok) {
        alert("Registration successful! Please log in.")
        setCurrentScreen("login")
      } else {
        alert("Registration failed")
      }
    } catch (error) {
      alert("Failed to connect to server")
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen bg-gradient-to-br from-amber-50 to-orange-100 flex items-center justify-center p-4">
      {/* Login Screen */}
      {currentScreen === "login" && (
        <div className="w-full max-w-4xl">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
            {/* Branding Section */}
            <div className="hidden md:flex flex-col justify-center">
              <div className="mb-6">
                <div className="w-40 h-40 bg-gradient-to-br from-orange-400 to-amber-500 rounded-lg flex items-center justify-center text-white text-4xl font-bold">
                  ST
                </div>
              </div>
              <h1 className="text-5xl font-black text-gray-900 mb-4">Comfort is everything</h1>
              <p className="text-lg text-amber-900 mb-8 max-w-sm">
                Find the best shoes for comfort in your daily activities
              </p>
              <div className="w-64 h-64 bg-gradient-to-br from-orange-300 to-amber-400 rounded-lg flex items-center justify-center text-white text-6xl">
                👟
              </div>
            </div>

            {/* Form Section */}
            <div className="bg-gray-900 rounded-3xl shadow-2xl p-8 md:p-10">
              <h2 className="text-4xl font-bold text-white text-center mb-8">Login</h2>

              {successMessage && (
                <div className="bg-green-100 text-green-700 p-3 rounded-lg mb-6 text-center font-semibold">
                  {successMessage}
                </div>
              )}

              <form onSubmit={handleLogin} className="space-y-6">
                <div>
                  <label className="block text-sm font-semibold text-amber-900 mb-2">Username :</label>
                  <input
                    type="text"
                    placeholder="Username"
                    value={username}
                    onChange={(e) => setUsername(e.target.value)}
                    disabled={loading}
                    className="w-full px-4 py-3 rounded-xl bg-white text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                  />
                </div>

                <div>
                  <label className="block text-sm font-semibold text-amber-900 mb-2">Password :</label>
                  <div className="relative">
                    <input
                      type={showPassword ? "text" : "password"}
                      placeholder="••••••"
                      value={password}
                      onChange={(e) => setPassword(e.target.value)}
                      disabled={loading}
                      className="w-full px-4 py-3 pr-12 rounded-xl bg-white text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                    />
                    <button
                      type="button"
                      onClick={() => setShowPassword(!showPassword)}
                      className="absolute right-4 top-1/2 -translate-y-1/2 text-amber-900 hover:text-amber-700"
                    >
                      {showPassword ? <EyeOff size={20} /> : <Eye size={20} />}
                    </button>
                  </div>
                </div>

                <button
                  type="submit"
                  disabled={loading}
                  className="w-full bg-orange-500 hover:bg-amber-700 text-white font-bold py-3 rounded-xl transition-colors disabled:opacity-50"
                >
                  {loading ? "Logging in..." : "Login"}
                </button>
              </form>

              <button
                onClick={() => setShowForgotModal(true)}
                className="w-full text-center mt-4 text-amber-900 font-bold underline hover:text-amber-700"
              >
                Forgot Password?
              </button>

              <div className="mt-8 text-center">
                <p className="text-gray-300">
                  Don't have an account?{" "}
                  <button
                    onClick={() => setShowRoleModal(true)}
                    className="text-amber-900 font-bold underline hover:text-amber-700"
                  >
                    Signup
                  </button>
                </p>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Forgot Password Modal */}
      {showForgotModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
          <div className="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md">
            <h2 className="text-2xl font-bold text-amber-900 mb-6">Forgot Password</h2>
            <form onSubmit={handleForgotPassword} className="space-y-4">
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Enter Email:</label>
                <input
                  type="email"
                  placeholder="your@email.com"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <button
                type="submit"
                disabled={loading}
                className="w-full bg-orange-500 hover:bg-amber-700 text-white font-bold py-2 rounded-lg transition-colors disabled:opacity-50"
              >
                {loading ? "Sending..." : "Send Password"}
              </button>
            </form>
            <button
              onClick={() => setShowForgotModal(false)}
              className="w-full mt-4 text-gray-600 hover:text-gray-800 font-semibold"
            >
              Close
            </button>
          </div>
        </div>
      )}

      {/* Role Selection Modal */}
      {showRoleModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
          <div className="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md">
            <h2 className="text-2xl font-bold text-amber-900 mb-6 text-center">Select Your Role</h2>
            <div className="space-y-4">
              <button
                onClick={() => {
                  setShowRoleModal(false)
                  setCurrentScreen("buyer-register")
                }}
                className="w-full bg-orange-500 hover:bg-amber-700 text-white font-bold py-3 rounded-lg transition-colors flex items-center justify-center gap-2"
              >
                <User size={20} />
                Buyer
              </button>
              <button
                onClick={() => {
                  setShowRoleModal(false)
                  setCurrentScreen("seller-register")
                }}
                className="w-full bg-gray-900 hover:bg-gray-800 text-white font-bold py-3 rounded-lg transition-colors flex items-center justify-center gap-2"
              >
                <Mail size={20} />
                Seller
              </button>
            </div>
            <button
              onClick={() => setShowRoleModal(false)}
              className="w-full mt-4 text-gray-600 hover:text-gray-800 font-semibold"
            >
              Close
            </button>
          </div>
        </div>
      )}

      {/* Buyer Registration Screen */}
      {currentScreen === "buyer-register" && (
        <div className="w-full max-w-md">
          <div className="bg-gray-900 rounded-3xl shadow-2xl p-8">
            <button
              onClick={() => setCurrentScreen("login")}
              className="flex items-center gap-2 text-amber-900 font-semibold mb-6 hover:text-amber-700"
            >
              <ArrowLeft size={20} />
              Back
            </button>
            <h2 className="text-3xl font-bold text-white text-center mb-8">Buyer Registration</h2>

            <form onSubmit={(e) => handleRegister(e, "buyer")} className="space-y-4">
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Email :</label>
                <input
                  type="email"
                  name="email"
                  placeholder="your@email.com"
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Username :</label>
                <input
                  type="text"
                  name="username"
                  placeholder="Username"
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Password :</label>
                <input
                  type="password"
                  name="password"
                  placeholder="••••••"
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Confirm Password :</label>
                <input
                  type="password"
                  name="confirmPassword"
                  placeholder="••••••"
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <button
                type="submit"
                disabled={loading}
                className="w-full bg-orange-500 hover:bg-amber-700 text-white font-bold py-2 rounded-lg transition-colors disabled:opacity-50"
              >
                {loading ? "Registering..." : "Register"}
              </button>
            </form>
          </div>
        </div>
      )}

      {/* Seller Registration Screen */}
      {currentScreen === "seller-register" && (
        <div className="w-full max-w-md">
          <div className="bg-gray-900 rounded-3xl shadow-2xl p-8">
            <button
              onClick={() => setCurrentScreen("login")}
              className="flex items-center gap-2 text-amber-900 font-semibold mb-6 hover:text-amber-700"
            >
              <ArrowLeft size={20} />
              Back
            </button>
            <h2 className="text-3xl font-bold text-white text-center mb-8">Seller Registration</h2>

            <form onSubmit={(e) => handleRegister(e, "seller")} className="space-y-4">
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Email :</label>
                <input
                  type="email"
                  name="email"
                  placeholder="your@email.com"
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Username :</label>
                <input
                  type="text"
                  name="username"
                  placeholder="Username"
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Store Name :</label>
                <input
                  type="text"
                  name="storeName"
                  placeholder="Your Store Name"
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Password :</label>
                <input
                  type="password"
                  name="password"
                  placeholder="••••••"
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <div>
                <label className="block text-sm font-semibold text-amber-900 mb-2">Confirm Password :</label>
                <input
                  type="password"
                  name="confirmPassword"
                  placeholder="••••••"
                  disabled={loading}
                  className="w-full px-4 py-2 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-50"
                />
              </div>
              <button
                type="submit"
                disabled={loading}
                className="w-full bg-orange-500 hover:bg-amber-700 text-white font-bold py-2 rounded-lg transition-colors disabled:opacity-50"
              >
                {loading ? "Registering..." : "Register"}
              </button>
            </form>
          </div>
        </div>
      )}
    </div>
  )
}
